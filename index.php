<?php

include "auth.php";
verificarLogin();

include "conexao.php";

if (isset($_POST['baixar'])) {

    validarTokenCSRF();

    $id = (int)($_POST['id'] ?? 0);
    $qtd = (int)($_POST['qtd'] ?? 0);

    if ($id > 0 && $qtd > 0) {

        $stmt = $conn->prepare("
            SELECT *
            FROM produtos
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->bind_param("i", $id);
        $stmt->execute();

        $produto = $stmt->get_result()->fetch_assoc();

        if ($produto && (int)$produto['quantidade'] >= $qtd) {

            $novaQuantidade = (int)$produto['quantidade'] - $qtd;

            if ($novaQuantidade <= 0) {

                $delete = $conn->prepare("
                    DELETE FROM produtos
                    WHERE id = ?
                ");

                $delete->bind_param("i", $id);
                $delete->execute();

            } else {

                $update = $conn->prepare("
                    UPDATE produtos
                    SET quantidade = ?
                    WHERE id = ?
                ");

                $update->bind_param("ii", $novaQuantidade, $id);
                $update->execute();

            }

            $tipo = "SAÍDA";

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
                $produto['descricao'],
                $qtd
            );

            $hist->execute();

            $_SESSION['mensagem_sucesso'] = "Baixa realizada com sucesso.";

        } else {

            $_SESSION['mensagem_erro'] = "Quantidade inválida ou insuficiente em estoque.";

        }

    } else {

        $_SESSION['mensagem_erro'] = "Selecione um item e informe uma quantidade válida.";

    }

    header("Location: index.php");
    exit;
}

$mensagemSucesso = $_SESSION['mensagem_sucesso'] ?? '';
$mensagemErro = $_SESSION['mensagem_erro'] ?? '';

unset($_SESSION['mensagem_sucesso']);
unset($_SESSION['mensagem_erro']);

$busca = trim($_GET['busca'] ?? '');
$categoria = $_GET['categoria'] ?? '';

if (!in_array($categoria, ['pecas', 'reagentes', ''], true)) {
    $categoria = '';
}

$sql = "
    SELECT *
    FROM produtos
    WHERE 1 = 1
";

$params = [];
$types = "";

if ($busca !== '') {

    $sql .= "
        AND (
            descricao LIKE ?
            OR lote LIKE ?
            OR endereco LIKE ?
        )
    ";

    $buscaLike = "%{$busca}%";

    $params[] = $buscaLike;
    $params[] = $buscaLike;
    $params[] = $buscaLike;

    $types .= "sss";
}

if ($categoria !== '') {

    $sql .= " AND categoria = ?";

    $params[] = $categoria;

    $types .= "s";
}

$sql .= "
    ORDER BY categoria ASC, descricao ASC
";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();

$result = $stmt->get_result();

$total = $result->num_rows;

$ultimaAtualizacao = $conn->query("
    SELECT data
    FROM historico
    ORDER BY id DESC
    LIMIT 1
");

$ultima = $ultimaAtualizacao ? $ultimaAtualizacao->fetch_assoc() : null;

$csrf = gerarTokenCSRF();

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>

<meta charset="UTF-8">
<title>Estoque</title>
<link rel="stylesheet" href="style.css">

</head>

<body>

<div class="app">

<?php include "menu.php"; ?>

<div class="content">

    <div class="topbar">

        <div class="page-title">
            ESTOQUE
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

    <form method="GET">

        <div class="filters">

            <div class="filter-group">

                <label>
                    Categoria
                </label>

                <select
                    name="categoria"
                    class="select-box"
                    onchange="this.form.submit()"
                >

                    <option value="">
                        Todos
                    </option>

                    <option
                        value="pecas"
                        <?= $categoria === 'pecas' ? 'selected' : '' ?>
                    >
                        Peças
                    </option>

                    <option
                        value="reagentes"
                        <?= $categoria === 'reagentes' ? 'selected' : '' ?>
                    >
                        Reagentes
                    </option>

                </select>

            </div>

            <div class="filter-group">

                <label>
                    Buscar por descrição, lote ou endereço
                </label>

                <div class="search-box">

                    🔍

                    <input
                        type="text"
                        name="busca"
                        value="<?= escapar($busca) ?>"
                        placeholder="Pesquisar..."
                    >

                </div>

            </div>

            <div class="filter-action">

                <a
                    href="exportar_excel.php"
                    class="btn-export"
                >
                    ⇩ EXPORTAR EXCEL
                </a>

            </div>

        </div>

    </form>

    <div class="table-info">
        Mostrando <?= (int)$total ?> itens
    </div>

    <div class="ultima-atualizacao">

        ⏱ Última atualização do estoque:

        <strong>

            <?php if ($ultima): ?>

                <?= date('d/m/Y H:i', strtotime($ultima['data'])) ?>

            <?php else: ?>

                Nenhuma movimentação registrada

            <?php endif; ?>

        </strong>

    </div>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= escapar($csrf) ?>"
        >

        <div class="baixa-area">

            <input
                type="number"
                name="qtd"
                min="1"
                placeholder="Quantidade para baixa"
                required
            >

            <button
                type="submit"
                name="baixar"
                class="btn-baixa"
            >
                DAR BAIXA NO ITEM SELECIONADO
            </button>

        </div>

        <div class="table-wrapper">

            <table>

                <tr>
                    <th></th>
                    <th>Categoria</th>
                    <th>Descrição</th>
                    <th>Quantidade</th>
                    <th>Lote</th>
                    <th>Endereço</th>
                </tr>

                <?php while ($row = $result->fetch_assoc()): ?>

                <tr
                    class="linha-produto"
                    onclick="selecionarLinha(this)"
                >

                    <td>

                        <input
                            type="radio"
                            name="id"
                            value="<?= (int)$row['id'] ?>"
                            class="radio-hidden"
                            required
                        >

                        <div class="select-circle"></div>

                    </td>

                    <td>

                        <span class="tag <?= escapar($row['categoria']) ?>">
                            <?= strtoupper(escapar($row['categoria'])) ?>
                        </span>

                    </td>

                    <td>
                        <?= escapar($row['descricao']) ?>
                    </td>

                    <td>
                        <?= (int)$row['quantidade'] ?>
                    </td>

                    <td>
                        <?= escapar($row['lote']) ?>
                    </td>

                    <td>
                        <?= escapar($row['endereco']) ?>
                    </td>

                </tr>

                <?php endwhile; ?>

            </table>

        </div>

    </form>

</div>

</div>

<script>

function selecionarLinha(linha){

    document
        .querySelectorAll('.linha-produto')
        .forEach(item => {
            item.classList.remove('linha-selecionada');
        });

    linha.classList.add('linha-selecionada');

    linha
        .querySelector('input[type="radio"]')
        .checked = true;
}

</script>

</body>
</html>