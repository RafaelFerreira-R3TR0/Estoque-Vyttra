<?php

include "auth.php";
verificarLogin();

include "conexao.php";

$mensagemSucesso = '';
$mensagemErro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    validarTokenCSRF();

    $senhaAtual = $_POST['senha_atual'] ?? '';
    $novaSenha = $_POST['nova_senha'] ?? '';
    $confirmarSenha = $_POST['confirmar_senha'] ?? '';

    $usuarioId = (int)($_SESSION['usuario_id'] ?? 0);

    if ($senhaAtual === '' || $novaSenha === '' || $confirmarSenha === '') {

        $mensagemErro = 'Preencha todos os campos.';

    } elseif ($novaSenha !== $confirmarSenha) {

        $mensagemErro = 'A nova senha e a confirmação não conferem.';

    } elseif (strlen($novaSenha) < 8) {

        $mensagemErro = 'A nova senha precisa ter pelo menos 8 caracteres.';

    } elseif (
        !preg_match('/[A-Z]/', $novaSenha) ||
        !preg_match('/[a-z]/', $novaSenha) ||
        !preg_match('/[0-9]/', $novaSenha)
    ) {

        $mensagemErro = 'A nova senha precisa ter letra maiúscula, letra minúscula e número.';

    } else {

        $stmt = $conn->prepare("
            SELECT senha_hash
            FROM usuarios
            WHERE id = ?
            AND ativo = 1
            LIMIT 1
        ");

        $stmt->bind_param("i", $usuarioId);
        $stmt->execute();

        $usuario = $stmt->get_result()->fetch_assoc();

        if (!$usuario || !password_verify($senhaAtual, $usuario['senha_hash'])) {

            $mensagemErro = 'Senha atual incorreta.';

        } else {

            $novoHash = password_hash($novaSenha, PASSWORD_DEFAULT);

            $update = $conn->prepare("
                UPDATE usuarios
                SET senha_hash = ?
                WHERE id = ?
            ");

            $update->bind_param("si", $novoHash, $usuarioId);

            if ($update->execute()) {

                $mensagemSucesso = 'Senha alterada com sucesso.';

            } else {

                $mensagemErro = 'Erro ao alterar senha.';

            }
        }
    }
}

$csrf = gerarTokenCSRF();

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
<meta charset="UTF-8">
<title>Trocar Senha</title>
<link rel="stylesheet" href="style.css">
</head>

<body>

<div class="app">

<?php include "menu.php"; ?>

<div class="content">

    <div class="topbar">

        <div class="page-title">
            TROCAR SENHA
        </div>

        <div class="user-box">
            👤 <?= escapar($_SESSION['usuario_nome'] ?? 'admin') ?>
        </div>

    </div>

    <?php if ($mensagemSucesso): ?>

        <div class="alert success">
            <?= escapar($mensagemSucesso) ?>
        </div>

    <?php endif; ?>

    <?php if ($mensagemErro): ?>

        <div class="alert error">
            <?= escapar($mensagemErro) ?>
        </div>

    <?php endif; ?>

    <form method="POST" autocomplete="off">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapar($csrf) ?>"
        >

        <div class="form-card senha-card">

            <input
                type="password"
                name="senha_atual"
                placeholder="Senha atual"
                required
                autocomplete="current-password"
            >

            <input
                type="password"
                name="nova_senha"
                placeholder="Nova senha"
                required
                autocomplete="new-password"
            >

            <input
                type="password"
                name="confirmar_senha"
                placeholder="Confirmar nova senha"
                required
                autocomplete="new-password"
            >

            <button type="submit">
                Alterar Senha
            </button>

        </div>

    </form>

    <div class="security-box">
        <strong>Recomendação:</strong>
        use uma senha com pelo menos 8 caracteres, misturando letras maiúsculas, minúsculas, números e símbolos.
    </div>

</div>

</div>

</body>
</html>