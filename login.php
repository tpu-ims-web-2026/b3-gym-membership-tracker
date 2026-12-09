<?php
require 'config.php';
require 'functions.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $st = $pdo->prepare('SELECT id, username, password_hash, role FROM users WHERE username = :u');
    $st->execute([':u' => $username]);
    $u = $st->fetch();

    if ($u && password_verify($password, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id']  = $u['id'];
        $_SESSION['username'] = $u['username'];
        $_SESSION['role']     = $u['role'];
        header('Location: members.php');
        exit;
    }
    $errors[] = 'Kullanıcı adı veya şifre yanlış.';
}
$title = 'Giriş';
include 'header.php';
?>
<h1>Giriş yap</h1>
<form method="post" class="js-validate" novalidate>
    <ul class="errors js-errors"><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul>
    <label>Kullanıcı adı
        <input type="text" name="username" data-min="1" data-label="Kullanıcı adı">
    </label>
    <label>Şifre
        <input type="password" name="password" data-min="1" data-label="Şifre">
    </label>
    <button class="btn" type="submit">Giriş</button>
</form>
<?php include 'footer.php'; ?>
