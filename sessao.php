<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);

if (basename($_SERVER['PHP_SELF']) === basename(__FILE__)) {
    header("Location: index.php");
    exit();
}

if (ob_get_level() === 0) {
    ob_start();
}
ini_set('implicit_flush', '0');

$is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

if (!$is_https && isset($_SERVER['HTTP_HOST']) && strpos($_SERVER['HTTP_HOST'], 'localhost') === false && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header("Location: https://" . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'], true, 301);
    exit();
}

$duracao = 28800; // 8 horas
ini_set('session.gc_maxlifetime', (string)$duracao);
ini_set('session.cookie_lifetime', (string)$duracao);
ini_set('session.use_strict_mode', '1');

$dir_sessao = dirname(__DIR__) . '/sessoes_check';
if (!is_dir($dir_sessao)) {
    @mkdir($dir_sessao, 0700, true);
}
if (is_dir($dir_sessao) && is_writable($dir_sessao)) {
    session_save_path($dir_sessao);
}

if (session_status() === PHP_SESSION_NONE) {
    session_name('CHECK_SESSID');
    session_set_cookie_params([
        'lifetime' => $duracao,
        'path'     => '/',
        'secure'   => $is_https,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

if (isset($_SESSION['ultimo_acesso']) && (time() - $_SESSION['ultimo_acesso'] > $duracao)) {
    session_unset();
    session_destroy();
    session_start();
}

$_SESSION['ultimo_acesso'] = time();