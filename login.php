<?php

include "seguranca.php";
include "conexao.php";

iniciarSessaoSegura();
protegerHeaders();

if (isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit;
}

$erro = '';

function registrarTentativa($conn, $usuario, $sucesso) {

    $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconhecido';

    $stmt = $conn->prepare("
        INSERT INTO tentativas_login
        (usuario, ip, sucesso, data_tentativa)
        VALUES
        (?, ?, ?, NOW())
    ");

    $stmt->bind_param("ssi", $usuario, $ip, $sucesso);
    $stmt->execute();
}

function muitasTentativas($conn, $usuario) {

    $ip = $_SERVER['REMOTE_ADDR'] ?? 'desconhecido';

    $stmt = $conn->prepare("
        SELECT COUNT(*) AS total
        FROM tentativas_login
        WHERE 
            usuario = ?
            AND ip = ?
            AND sucesso = 0
            AND data_tentativa >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)
    ");

    $stmt->bind_param("ss", $usuario, $ip);
    $stmt->execute();

    $resultado = $stmt->get_result()->fetch_assoc();

    return $resultado['total'] >= 5;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    validarTokenCSRF();

    $usuario = trim($_POST['usuario'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($usuario === '' || $senha === '') {

        $erro = 'Preencha usuário e senha.';

    } elseif (muitasTentativas($conn, $usuario)) {

        $erro = 'Muitas tentativas incorretas. Aguarde 15 minutos e tente novamente.';

    } else {

        $stmt = $conn->prepare("
            SELECT id, nome, usuario, senha_hash, nivel, ativo
            FROM usuarios
            WHERE usuario = ?
            LIMIT 1
        ");

        $stmt->bind_param("s", $usuario);
        $stmt->execute();

        $resultado = $stmt->get_result();
        $dadosUsuario = $resultado->fetch_assoc();

        if (
            $dadosUsuario &&
            $dadosUsuario['ativo'] == 1 &&
            password_verify($senha, $dadosUsuario['senha_hash'])
        ) {

            registrarTentativa($conn, $usuario, 1);

            session_regenerate_id(true);

            $_SESSION['usuario_id'] = $dadosUsuario['id'];
            $_SESSION['usuario_nome'] = $dadosUsuario['nome'];
            $_SESSION['usuario_login'] = $dadosUsuario['usuario'];
            $_SESSION['usuario_nivel'] = $dadosUsuario['nivel'];

            header("Location: index.php");
            exit;

        } else {

            registrarTentativa($conn, $usuario, 0);
            $erro = 'Usuário ou senha inválidos.';

        }
    }
}

$csrf = gerarTokenCSRF();

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
<meta charset="UTF-8">
<title>Login Seguro</title>
<link rel="stylesheet" href="style.css">
</head>

<body class="login-page">

<div class="login-card">

    <div class="login-title">
        ESTOQUE
    </div>

    <div class="login-sub">
        Acesso administrativo seguro
    </div>

    <?php if($erro): ?>
        <div class="alert error">
            <?= escapar($erro) ?>
        </div>
    <?php endif; ?>

    <form method="POST" autocomplete="off">

        <input type="hidden" name="csrf_token" value="<?= escapar($csrf) ?>">

        <input
            type="text"
            name="usuario"
            placeholder="Usuário"
            required
            autocomplete="username"
        >

        <input
            type="password"
            name="senha"
            placeholder="Senha"
            required
            autocomplete="current-password"
        >

        <button type="submit">
            Entrar
        </button>

    </form>

</div>

</body>
</html>