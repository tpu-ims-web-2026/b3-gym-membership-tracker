<?php
session_start();

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function is_logged_in() { return isset($_SESSION['user_id']); }
function is_admin() { return ($_SESSION['role'] ?? '') === 'admin'; }

function require_login() {
    if (!is_logged_in()) { header('Location: login.php'); exit; }
}
function require_admin() {
    require_login();
    if (!is_admin()) { http_response_code(403); exit('403 - Bu sayfa sadece admin içindir.'); }
}
function flash($msg = null) {
    if ($msg !== null) { $_SESSION['flash'] = $msg; return null; }
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}
