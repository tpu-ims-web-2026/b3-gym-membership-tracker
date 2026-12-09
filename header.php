<?php /* header.php: her sayfada include ile eklenir. $title bekler. */ ?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'IronGate Gym') ?></title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header class="site-header">
    <div class="brand">IronGate Gym</div>
    <nav>
        <a href="index.php">Paketler</a>
        <?php if (is_logged_in()): ?>
            <a href="members.php">Üyelikler</a>
            <a href="membership_form.php">Yeni Üyelik</a>
            <a href="checkin.php">Giriş Kaydı</a>
            <?php if (is_admin()): ?><a href="admin.php">Admin</a><?php endif; ?>
            <a href="logout.php">Çıkış (<?= e($_SESSION['username']) ?>)</a>
        <?php else: ?>
            <a href="login.php">Giriş</a>
            <a href="register.php">Kayıt</a>
        <?php endif; ?>
    </nav>
</header>
<main>
<?php if ($m = flash()): ?>
    <p class="msg ok"><?= e($m) ?></p>
<?php endif; ?>
