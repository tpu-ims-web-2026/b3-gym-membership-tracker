<?php
require 'config.php';
require 'functions.php';
require_login();

// Silme: sadece admin, POST ile
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    require_admin();
    $id = (int)($_POST['id'] ?? 0);
    $st = $pdo->prepare('SELECT photo FROM memberships WHERE id = :id');
    $st->execute([':id' => $id]);
    $old = $st->fetch();
    if ($old) {
        $pdo->prepare('DELETE FROM memberships WHERE id = :id')->execute([':id' => $id]);
        if ($old['photo'] && is_file('uploads/' . $old['photo'])) { unlink('uploads/' . $old['photo']); }
        flash('Üyelik silindi.');
    }
    header('Location: members.php');
    exit;
}

// Arama + filtre
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$sql = "SELECT m.id, m.start_date, m.end_date, m.photo, u.username, p.name AS plan,
               (m.end_date >= CURDATE()) AS active
        FROM memberships m
        JOIN users u ON u.id = m.user_id
        JOIN plans p ON p.id = m.plan_id
        WHERE 1=1";
$params = [];
if (!is_admin()) {
    $sql .= " AND m.user_id = :uid";
    $params[':uid'] = $_SESSION['user_id'];
}
if ($q !== '') {
    $sql .= " AND u.username LIKE :q";
    $params[':q'] = "%$q%";
}
if ($status === 'active')  { $sql .= " AND m.end_date >= CURDATE()"; }
if ($status === 'expired') { $sql .= " AND m.end_date < CURDATE()"; }
$sql .= " ORDER BY m.end_date DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$title = 'Üyelikler';
include 'header.php';
?>
<h1>Üyelikler</h1>
<form method="get" class="inline">
    <input type="text" name="q" placeholder="Kullanıcı ara" value="<?= e($q) ?>">
    <select name="status">
        <option value="">Hepsi</option>
        <option value="active"  <?= $status === 'active' ? 'selected' : '' ?>>Aktif</option>
        <option value="expired" <?= $status === 'expired' ? 'selected' : '' ?>>Süresi dolmuş</option>
    </select>
    <button class="btn" type="submit">Ara</button>
</form>
<input type="text" id="filter" placeholder="Tabloda anında filtrele...">
<div class="table-wrap">
<table id="list">
    <thead><tr><th>Foto</th><th>Üye</th><th>Paket</th><th>Başlangıç</th><th>Bitiş</th><th>Durum</th><?php if (is_admin()): ?><th>İşlem</th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr>
            <td><?php if ($r['photo']): ?><img class="thumb" src="uploads/<?= e($r['photo']) ?>" alt="foto"><?php endif; ?></td>
            <td><?= e($r['username']) ?></td>
            <td><?= e($r['plan']) ?></td>
            <td><?= e($r['start_date']) ?></td>
            <td><?= e($r['end_date']) ?></td>
            <td><span class="badge <?= $r['active'] ? 'on' : 'off' ?>"><?= $r['active'] ? 'Aktif' : 'Süresi dolmuş' ?></span></td>
            <?php if (is_admin()): ?>
            <td>
                <a href="membership_form.php?id=<?= (int)$r['id'] ?>">Düzenle</a>
                <form method="post" class="inline" onsubmit="return confirm('Silinsin mi?');">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                    <button type="submit" class="link-btn">Sil</button>
                </form>
            </td>
            <?php endif; ?>
        </tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="7">Kayıt yok.</td></tr><?php endif; ?>
    </tbody>
</table>
</div>
<?php include 'footer.php'; ?>
