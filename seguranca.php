<?php

function iniciarSessaoSegura() {

    if (session_status() === PHP_SESSION_NONE) {

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => false,
            'httponly' => true,
            'samesite' => 'Strict'
        ]);

        session_start();
    }
}

function protegerHeaders() {

    header("X-Frame-Options: SAMEORIGIN");
    header("X-Content-Type-Options: nosniff");
    header("Referrer-Policy: strict-origin-when-cross-origin");
}

function escapar($valor) {
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}

function gerarTokenCSRF() {

    iniciarSessaoSegura();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function validarTokenCSRF() {

    iniciarSessaoSegura();

    $tokenFormulario = $_POST['csrf_token'] ?? '';
    $tokenSessao = $_SESSION['csrf_token'] ?? '';

    if (
        empty($tokenFormulario) ||
        empty($tokenSessao) ||
        !hash_equals($tokenSessao, $tokenFormulario)
    ) {
        die("Ação bloqueada por segurança. Atualize a página e tente novamente.");
    }
}

function usuarioLogado() {
    iniciarSessaoSegura();
    return isset($_SESSION['usuario_id']);
}

?>