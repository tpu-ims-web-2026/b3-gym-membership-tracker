<?php
require 'config.php';
require 'functions.php';
require_login();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mid = (int)($_POST['membership_id'] ?? 0);

    // İMZA ÖZELLİĞİ: süresi dolmuş üyelik için giriş açılamaz
    $sql = 'SELECT m.id, m.user_id, m.end_date, (m.end_date >= CURDATE()) AS active
            FROM memberships m WHERE m.id = :id';
    $params = [':id' => $mid];
    if (!is_admin()) {                       // üye sadece kendi üyeliğine giriş açabilir
        $sql .= ' AND m.user_id = :uid';
        $params[':uid'] = $_SESSION['user_id'];
    }
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $m = $st->fetch();

    if (!$m) {
        $errors[] = 'Üyelik bulunamadı.';
    } elseif (!$m['active']) {
        $errors[] = 'Bu üyeliğin süresi ' . $m['end_date'] . ' tarihinde dolmuş. Giriş reddedildi.';
    } else {
        // aynı gün ikinci giriş de reddedilir
        $st = $pdo->prepare('SELECT id FROM checkins WHERE membership_id = :id AND DATE(checkin_time) = CURDATE()');
        $st->execute([':id' => $mid]);
        if ($st->fetch()) {
            $errors[] = 'Bu üye bugün zaten giriş yaptı.';
        } else {
            $pdo->prepare('INSERT INTO checkins (membership_id, checkin_time) VALUES (:id, NOW())')->execute([':id' => $mid]);
            flash('Giriş kaydedildi.');
            header('Location: checkin.php');
            exit;
        }
    }
}

// seçim listesi
if (is_admin()) {
    $st = $pdo->query('SELECT m.id, u.username, p.name AS plan, m.end_date FROM memberships m JOIN users u ON u.id=m.user_id JOIN plans p ON p.id=m.plan_id ORDER BY u.username');
} else {
    $st = $pdo->prepare('SELECT m.id, u.username, p.name AS plan, m.end_date FROM memberships m JOIN users u ON u.id=m.user_id JOIN plans p ON p.id=m.plan_id WHERE m.user_id = :uid');
    $st->execute([':uid' => $_SESSION['user_id']]);
}
$options = $st->fetchAll();

// son girişler
if (is_admin()) {
    $st = $pdo->query('SELECT c.checkin_time, u.username FROM checkins c JOIN memberships m ON m.id=c.membership_id JOIN users u ON u.id=m.user_id ORDER BY c.checkin_time DESC LIMIT 10');
} else {
    $st = $pdo->prepare('SELECT c.checkin_time, u.username FROM checkins c JOIN memberships m ON m.id=c.membership_id JOIN users u ON u.id=m.user_id WHERE m.user_id = :uid ORDER BY c.checkin_time DESC LIMIT 10');
    $st->execute([':uid' => $_SESSION['user_id']]);
}
$recent = $st->fetchAll();

$title = 'Giriş kaydı';
include 'header.php';
?>
<h1>Salon giriş kaydı</h1>
<form method="post">
    <ul class="errors"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    <label>Üyelik
        <select name="membership_id">
            <?php foreach ($options as $o): ?>
                <option value="<?= (int)$o['id'] ?>"><?= e($o['username']) ?> - <?= e($o['plan']) ?> (bitiş <?= e($o['end_date']) ?>)</option>
            <?php endforeach; ?>
        </select>
    </label>
    <button class="btn" type="submit">Giriş yap</button>
</form>
<h2>Son girişler</h2>
<ul>
    <?php foreach ($recent as $r): ?>
        <li><?= e($r['username']) ?> - <?= e($r['checkin_time']) ?></li>
    <?php endforeach; ?>
    <?php if (!$recent): ?><li>Henüz giriş yok.</li><?php endif; ?>
</ul>
<?php include 'footer.php'; ?>
