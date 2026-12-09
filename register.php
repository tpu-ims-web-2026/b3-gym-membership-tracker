<?php
require 'config.php';
require 'functions.php';

$errors = [];
$username = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';

    if (!preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) {
        $errors[] = 'Kullanıcı adı 3-20 karakter olmalı (harf, rakam, _).';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Şifre en az 6 karakter olmalı.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Şifreler aynı değil.';
    }
    if (!$errors) {
        $st = $pdo->prepare('SELECT id FROM users WHERE username = :u');
        $st->execute([':u' => $username]);
        if ($st->fetch()) { $errors[] = 'Bu kullanıcı adı alınmış.'; }
    }
    if (!$errors) {
        $st = $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (:u, :h, 'member')");
        $st->execute([':u' => $username, ':h' => password_hash($password, PASSWORD_DEFAULT)]);
        flash('Kayıt tamam, şimdi giriş yapabilirsin.');
        header('Location: login.php');
        exit;
    }
}
$title = 'Kayıt';
include 'header.php';
?>
<h1>Kayıt ol</h1>
<form method="post" class="js-validate" novalidate>
    <ul class="errors js-errors"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    <label>Kullanıcı adı
        <input type="text" name="username" value="<?= e($username) ?>" data-min="3" data-label="Kullanıcı adı">
    </label>
    <label>Şifre
        <input type="password" name="password" data-min="6" data-label="Şifre">
    </label>
    <label>Şifre (tekrar)
        <input type="password" name="confirm">
    </label>
    <button class="btn" type="submit">Kayıt ol</button>
</form>
<?php include 'footer.php'; ?>
