<?php
require 'config.php';
require 'functions.php';
$plans = $pdo->query('SELECT * FROM plans ORDER BY price')->fetchAll();
$title = 'IronGate Gym - Paketler';
include 'header.php';
?>
<h1>IronGate Gym üyelik paketleri</h1>
<p>Paketini seç, üyeliğini oluştur, salona girişini kaydet.</p>
<section class="cards">
    <?php foreach ($plans as $p): ?>
        <article class="card">
            <h2><?= e($p['name']) ?></h2>
            <p class="price"><?= e(number_format($p['price'], 2)) ?> TL</p>
            <p><?= e($p['duration_days']) ?> gün</p>
        </article>
    <?php endforeach; ?>
</section>
<?php if (!is_logged_in()): ?>
    <p><a class="btn" href="register.php">Hemen kayıt ol</a></p>
<?php endif; ?>
<?php include 'footer.php'; ?>
