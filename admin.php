<?php
require 'config.php';
require 'functions.php';
require_admin();   // sunucuda kontrol

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'add_plan') {
        $name = trim($_POST['name'] ?? '');
        $days = (int)($_POST['duration_days'] ?? 0);
        $price = $_POST['price'] ?? '';
        if ($name === '' || strlen($name) > 50) { $errors[] = 'Paket adı 1-50 karakter olmalı.'; }
        if ($days < 1 || $days > 730) { $errors[] = 'Süre 1-730 gün olmalı.'; }
        if (!is_numeric($price) || $price < 0) { $errors[] = 'Fiyat geçersiz.'; }
        if (!$errors) {
            $pdo->prepare('INSERT INTO plans (name, duration_days, price) VALUES (:n, :d, :p)')
                ->execute([':n' => $name, ':d' => $days, ':p' => $price]);
            flash('Paket eklendi.');
            header('Location: admin.php');
            exit;
        }
    }
    if ($action === 'set_role') {
        $uid = (int)($_POST['user_id'] ?? 0);
        $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'member';
        if ($uid !== (int)$_SESSION['user_id']) {   // kendi rolünü değiştiremez
            $pdo->prepare('UPDATE users SET role = :r WHERE id = :id')->execute([':r' => $role, ':id' => $uid]);
            flash('Rol güncellendi.');
        }
        header('Location: admin.php');
        exit;
    }
}

$users = $pdo->query('SELECT id, username, role FROM users ORDER BY username')->fetchAll();
$plans = $pdo->query('SELECT * FROM plans ORDER BY price')->fetchAll();
$title = 'Admin paneli';
include 'header.php';
?>
<h1>Admin paneli</h1>

<h2>Yeni paket</h2>
<form method="post" class="js-validate" novalidate>
    <ul class="errors js-errors"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    <input type="hidden" name="action" value="add_plan">
    <label>Ad <input type="text" name="name" data-min="1" data-label="Ad"></label>
    <label>Süre (gün) <input type="number" name="duration_days" min="1" max="730"></label>
    <label>Fiyat (TL) <input type="number" name="price" step="0.01" min="0"></label>
    <button class="btn" type="submit">Ekle</button>
</form>

<h2>Paketler</h2>
<ul><?php foreach ($plans as $p): ?><li><?= e($p['name']) ?> - <?= e($p['duration_days']) ?> gün - <?= e($p['price']) ?> TL</li><?php endforeach; ?></ul>

<h2>Kullanıcılar</h2>
<div class="table-wrap">
<table>
    <thead><tr><th>Kullanıcı</th><th>Rol</th><th>İşlem</th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
        <tr>
            <td><?= e($u['username']) ?></td>
            <td><?= e($u['role']) ?></td>
            <td>
                <?php if ($u['id'] != $_SESSION['user_id']): ?>
                <form method="post" class="inline">
                    <input type="hidden" name="action" value="set_role">
                    <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                    <select name="role">
                        <option value="member" <?= $u['role'] === 'member' ? 'selected' : '' ?>>member</option>
                        <option value="admin" <?= $u['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
                    </select>
                    <button class="btn" type="submit">Kaydet</button>
                </form>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</div>
<?php include 'footer.php'; ?>
