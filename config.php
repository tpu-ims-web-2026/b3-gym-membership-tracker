<?php
// config.php : veritabanının nerede olduğunu bilen TEK dosya
date_default_timezone_set('Europe/Istanbul');
$local = ($_SERVER['SERVER_NAME'] ?? '') === 'localhost';
$host = $local ? 'localhost' : 'sql104.infinityfree.com';      // hostun MySQL adresi
$name = $local ? 'gymtracker' : 'if0_43636429_gymtracker';     // veritabanı adı
$user = $local ? 'root' : 'if0_43636429';                      // MySQL kullanıcı adı
$pass = $local ? '' : '***';                                   // GitHub'a ve zip'e *** olarak koy

$pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
