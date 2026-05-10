<?php

include "auth.php";
verificarLogin();

include "conexao.php";

if (isset($_POST['add'])) {

    validarTokenCSRF();

    $descricao = trim($_POST['descricao'] ?? '');
    $categoria = $_POST['categoria'] ?? '';
    $quantidade = (int)($_POST['quantidade'] ?? 0);
    $lote = trim($_POST['lote'] ?? '');
    $endereco = trim($_POST['endereco'] ?? '');

    if (
        $descricao !== '' &&
        in_array($categoria, ['pecas', 'reagentes'], true) &&
        $quantidade > 0 &&
        $lote !== '' &&
        $endereco !== ''
    ) {

        $verifica = $conn->prepare("
            SELECT id
            FROM produtos
            WHERE descricao = ?
            AND lote = ?
            AND categoria = ?
            LIMIT 1
        ");

        $verifica->bind_param(
            "sss",
            $descricao,
            $lote,
            $categoria
        );

        $verifica->execute();

        $resultadoVerifica = $verifica->get_result();

        if ($resultadoVerifica->num_rows === 0) {

            $stmt = $conn->prepare("
                INSERT INTO produtos
                (
                    descricao,
                    categoria,
                    quantidade,
                    lote,
                    endereco
                )
                VALUES
                (?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "ssiss",
                $descricao,
                $categoria,
                $quantidade,
                $lote,
                $endereco
            );

            if ($stmt->execute()) {

                $tipo = "ENTRADA";

                $hist = $conn->prepare("
                    INSERT INTO historico
                    (
                        tipo,
                        produto,
                        quantidade,
                        data
                    )
                    VALUES
                    (?, ?, ?, NOW())
                ");

                $hist->bind_param(
                    "ssi",
                    $tipo,
                    $descricao,
                    $quantidade
                );

                $hist->execute();

                $_SESSION['mensagem_sucesso'] = "Item cadastrado com sucesso.";

            } else {

                $_SESSION['mensagem_erro'] = "Erro ao cadastrar item.";

            }

        } else {

            $_SESSION['mensagem_erro'] = "Este item já está cadastrado com a mesma categoria e lote.";

        }

    } else {

        $_SESSION['mensagem_erro'] = "Preencha todos os campos corretamente.";

    }

    header("Location: produtos.php");
    exit;
}

$mensagemSucesso = $_SESSION['mensagem_sucesso'] ?? '';
$mensagemErro = $_SESSION['mensagem_erro'] ?? '';

unset($_SESSION['mensagem_sucesso']);
unset($_SESSION['mensagem_erro']);

$csrf = gerarTokenCSRF();

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>

<meta charset="UTF-8">
<title>Cadastrar Item</title>
<link rel="stylesheet" href="style.css">

</head>

<body>

<div class="app">

<?php include "menu.php"; ?>

<div class="content">

    <div class="topbar">

        <div class="page-title">
            CADASTRAR ITEM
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

        <div class="form-card">

            <input
                type="text"
                name="descricao"
                placeholder="Descrição"
                maxlength="255"
                required
            >

            <select
                name="categoria"
                required
            >

                <option value="">
                    Categoria
                </option>

                <option value="pecas">
                    Peças
                </option>

                <option value="reagentes">
                    Reagentes
                </option>

            </select>

            <input
                type="number"
                name="quantidade"
                placeholder="Quantidade"
                min="1"
                required
            >

            <input
                type="text"
                name="lote"
                placeholder="Lote"
                maxlength="100"
                required
            >

            <input
                type="text"
                name="endereco"
                placeholder="Endereço"
                maxlength="150"
                required
            >

            <button
                type="submit"
                name="add"
            >
                Adicionar Item
            </button>

        </div>

    </form>

</div>

</div>

</body>
</html>