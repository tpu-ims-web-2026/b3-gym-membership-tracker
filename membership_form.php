<?php
require 'config.php';
require 'functions.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$editing = $id > 0;
if ($editing) { require_admin(); }   // düzenleme sadece admin

$plans = $pdo->query('SELECT * FROM plans ORDER BY price')->fetchAll();
$users = is_admin() ? $pdo->query('SELECT id, username FROM users ORDER BY username')->fetchAll() : [];

$row = ['user_id' => $_SESSION['user_id'], 'plan_id' => '', 'start_date' => date('Y-m-d'), 'photo' => null];
if ($editing) {
    $st = $pdo->prepare('SELECT * FROM memberships WHERE id = :id');
    $st->execute([':id' => $id]);
    $row = $st->fetch();
    if (!$row) { http_response_code(404); exit('Üyelik bulunamadı.'); }
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $plan_id = (int)($_POST['plan_id'] ?? 0);
    $start   = $_POST['start_date'] ?? '';
    $user_id = is_admin() ? (int)($_POST['user_id'] ?? 0) : (int)$_SESSION['user_id'];

    $row['plan_id'] = $plan_id; $row['start_date'] = $start; $row['user_id'] = $user_id;

    // paket
    $st = $pdo->prepare('SELECT duration_days FROM plans WHERE id = :id');
    $st->execute([':id' => $plan_id]);
    $plan = $st->fetch();
    if (!$plan) { $errors[] = 'Geçerli bir paket seç.'; }

    // tarih
    $d = DateTime::createFromFormat('Y-m-d', $start);
    if (!$d || $d->format('Y-m-d') !== $start) { $errors[] = 'Geçerli bir başlangıç tarihi gir.'; }

    // kullanıcı
    $st = $pdo->prepare('SELECT id FROM users WHERE id = :id');
    $st->execute([':id' => $user_id]);
    if (!$st->fetch()) { $errors[] = 'Geçerli bir üye seç.'; }

    // fotoğraf yükleme: tür + boyut (en çok 1 MB)
    $newName = null;
    if (!empty($_FILES['photo']['name'])) {
        $f = $_FILES['photo'];
        if ($f['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Dosya yüklenemedi.';
        } elseif ($f['size'] > 1048576) {
            $errors[] = "Fotoğraf 1 MB'dan büyük olamaz.";
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
            if (!isset($allowed[$mime])) {
                $errors[] = 'Sadece JPG veya PNG yüklenebilir.';
            } else {
                $newName = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];
            }
        }
    }

    if (!$errors) {
        $end = (clone $d)->modify('+' . (int)$plan['duration_days'] . ' days')->format('Y-m-d');
        if ($newName) { move_uploaded_file($_FILES['photo']['tmp_name'], 'uploads/' . $newName); }

        if ($editing) {
            if ($newName && $row['photo'] && is_file('uploads/' . $row['photo'])) { unlink('uploads/' . $row['photo']); }
            $photo = $newName ?: $row['photo'];
            $st = $pdo->prepare('UPDATE memberships SET user_id=:u, plan_id=:p, start_date=:s, end_date=:e, photo=:ph WHERE id=:id');
            $st->execute([':u' => $user_id, ':p' => $plan_id, ':s' => $start, ':e' => $end, ':ph' => $photo, ':id' => $id]);
            flash('Üyelik güncellendi.');
        } else {
            $st = $pdo->prepare('INSERT INTO memberships (user_id, plan_id, start_date, end_date, photo) VALUES (:u, :p, :s, :e, :ph)');
            $st->execute([':u' => $user_id, ':p' => $plan_id, ':s' => $start, ':e' => $end, ':ph' => $newName]);
            flash('Üyelik oluşturuldu.');
        }
        header('Location: members.php');
        exit;
    }
}

$title = $editing ? 'Üyelik düzenle' : 'Yeni üyelik';
include 'header.php';
?>
<h1><?= e($title) ?></h1>
<form method="post" enctype="multipart/form-data">
    <ul class="errors"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    <?php if (is_admin()): ?>
    <label>Üye
        <select name="user_id">
            <?php foreach ($users as $u): ?>
                <option value="<?= (int)$u['id'] ?>" <?= $u['id'] == $row['user_id'] ? 'selected' : '' ?>><?= e($u['username']) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <?php endif; ?>
    <label>Paket
        <select name="plan_id">
            <option value="">Seç...</option>
            <?php foreach ($plans as $p): ?>
                <option value="<?= (int)$p['id'] ?>" <?= $p['id'] == $row['plan_id'] ? 'selected' : '' ?>>
                    <?= e($p['name']) ?> (<?= e($p['duration_days']) ?> gün, <?= e($p['price']) ?> TL)
                </option>
            <?php endforeach; ?>
        </select>
    </label>
    <label>Başlangıç tarihi
        <input type="date" name="start_date" value="<?= e($row['start_date']) ?>">
    </label>
    <label>Fotoğraf (JPG/PNG, en çok 1 MB)
        <input type="file" name="photo" id="photo" accept="image/jpeg,image/png">
    </label>
    <img id="preview" class="preview" alt="" <?= $row['photo'] ? 'src="uploads/' . e($row['photo']) . '"' : 'hidden' ?>>
    <button class="btn" type="submit">Kaydet</button>
</form>
<?php include 'footer.php'; ?>
