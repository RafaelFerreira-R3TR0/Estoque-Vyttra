<?php

include "auth.php";
verificarLogin();

include "conexao.php";

$totalItens = 0;
$totalPecas = 0;
$totalReagentes = 0;
$totalBaixo = 0;
$totalQuantidadeEstoque = 0;
$totalEntradas = 0;
$totalSaidas = 0;

$consulta = $conn->query("SELECT COUNT(*) AS total FROM produtos");
if ($consulta) {
    $totalItens = (int)$consulta->fetch_assoc()['total'];
}

$consulta = $conn->query("SELECT COUNT(*) AS total FROM produtos WHERE categoria = 'pecas'");
if ($consulta) {
    $totalPecas = (int)$consulta->fetch_assoc()['total'];
}

$consulta = $conn->query("SELECT COUNT(*) AS total FROM produtos WHERE categoria = 'reagentes'");
if ($consulta) {
    $totalReagentes = (int)$consulta->fetch_assoc()['total'];
}

$consulta = $conn->query("SELECT COUNT(*) AS total FROM produtos WHERE quantidade <= 5");
if ($consulta) {
    $totalBaixo = (int)$consulta->fetch_assoc()['total'];
}

$consulta = $conn->query("SELECT COALESCE(SUM(quantidade), 0) AS total FROM produtos");
if ($consulta) {
    $totalQuantidadeEstoque = (int)$consulta->fetch_assoc()['total'];
}

$consulta = $conn->query("SELECT COALESCE(SUM(quantidade), 0) AS total FROM historico WHERE tipo = 'ENTRADA'");
if ($consulta) {
    $totalEntradas = (int)$consulta->fetch_assoc()['total'];
}

$consulta = $conn->query("SELECT COALESCE(SUM(quantidade), 0) AS total FROM historico WHERE tipo = 'SAÍDA'");
if ($consulta) {
    $totalSaidas = (int)$consulta->fetch_assoc()['total'];
}

$maisSaem = $conn->query("
    SELECT 
        produto,
        SUM(quantidade) AS total_saida
    FROM historico
    WHERE tipo = 'SAÍDA'
    GROUP BY produto
    ORDER BY total_saida DESC
    LIMIT 10
");

$estoqueBaixo = $conn->query("
    SELECT 
        id,
        descricao,
        categoria,
        quantidade,
        lote,
        endereco
    FROM produtos
    WHERE quantidade <= 5
    ORDER BY quantidade ASC, descricao ASC
");

$porCategoria = $conn->query("
    SELECT 
        categoria,
        SUM(quantidade) AS quantidade_total,
        COUNT(*) AS tipos_itens
    FROM produtos
    GROUP BY categoria
");

$ultimasSaidas = $conn->query("
    SELECT 
        tipo,
        produto,
        quantidade,
        data
    FROM historico
    WHERE tipo = 'SAÍDA'
    ORDER BY id DESC
    LIMIT 10
");

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>

<meta charset="UTF-8">
<title>Relatórios</title>
<link rel="stylesheet" href="style.css">

</head>

<body>

<div class="app">

<?php include "menu.php"; ?>

<div class="content">

    <div class="topbar">

        <div class="page-title">
            RELATÓRIOS
        </div>

        <div class="user-box">
            👤 <?= escapar($_SESSION['usuario_nome'] ?? 'admin') ?>
        </div>

    </div>

    <div class="cards">

        <div class="card">
            <div class="card-title">Total de itens cadastrados</div>
            <div class="card-number"><?= (int)$totalItens ?></div>
        </div>

        <div class="card">
            <div class="card-title">Peças cadastradas</div>
            <div class="card-number"><?= (int)$totalPecas ?></div>
        </div>

        <div class="card">
            <div class="card-title">Reagentes cadastrados</div>
            <div class="card-number"><?= (int)$totalReagentes ?></div>
        </div>

        <div class="card">
            <div class="card-title">Itens com estoque baixo</div>
            <div class="card-number card-alert"><?= (int)$totalBaixo ?></div>
        </div>

        <div class="card">
            <div class="card-title">Quantidade total em estoque</div>
            <div class="card-number"><?= (int)$totalQuantidadeEstoque ?></div>
        </div>

        <div class="card">
            <div class="card-title">Total de entradas</div>
            <div class="card-number"><?= (int)$totalEntradas ?></div>
        </div>

        <div class="card">
            <div class="card-title">Total de saídas</div>
            <div class="card-number card-alert"><?= (int)$totalSaidas ?></div>
        </div>

    </div>

    <div class="table-info">
        Itens que mais saem do estoque
    </div>

    <div class="table-wrapper" style="margin-bottom:24px;">

        <table>

            <tr>
                <th>Produto</th>
                <th>Total de saídas</th>
            </tr>

            <?php if ($maisSaem && $maisSaem->num_rows > 0): ?>

                <?php while($row = $maisSaem->fetch_assoc()): ?>

                <tr>
                    <td><?= escapar($row['produto']) ?></td>
                    <td><?= (int)$row['total_saida'] ?></td>
                </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="2">
                        Ainda não existem saídas registradas.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

    <div class="table-info">
        Avisos de estoque baixo
    </div>

    <div class="table-wrapper" style="margin-bottom:24px;">

        <table>

            <tr>
                <th>Status</th>
                <th>Categoria</th>
                <th>Descrição</th>
                <th>Quantidade</th>
                <th>Lote</th>
                <th>Endereço</th>
            </tr>

            <?php if ($estoqueBaixo && $estoqueBaixo->num_rows > 0): ?>

                <?php while($row = $estoqueBaixo->fetch_assoc()): ?>

                <tr>

                    <td>
                        <span class="tag baixo">
                            BAIXO
                        </span>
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

            <?php else: ?>

                <tr>
                    <td colspan="6">
                        <span class="tag ok">OK</span>
                        Nenhum item com estoque baixo.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

    <div class="table-info">
        Resumo por categoria
    </div>

    <div class="table-wrapper" style="margin-bottom:24px;">

        <table>

            <tr>
                <th>Categoria</th>
                <th>Tipos de itens cadastrados</th>
                <th>Quantidade total em estoque</th>
            </tr>

            <?php if ($porCategoria && $porCategoria->num_rows > 0): ?>

                <?php while($row = $porCategoria->fetch_assoc()): ?>

                <tr>

                    <td>
                        <span class="tag <?= escapar($row['categoria']) ?>">
                            <?= strtoupper(escapar($row['categoria'])) ?>
                        </span>
                    </td>

                    <td>
                        <?= (int)$row['tipos_itens'] ?>
                    </td>

                    <td>
                        <?= (int)$row['quantidade_total'] ?>
                    </td>

                </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="3">
                        Nenhuma categoria registrada.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

    <div class="table-info">
        Últimas saídas registradas
    </div>

    <div class="table-wrapper">

        <table>

            <tr>
                <th>Produto</th>
                <th>Quantidade</th>
                <th>Data</th>
            </tr>

            <?php if ($ultimasSaidas && $ultimasSaidas->num_rows > 0): ?>

                <?php while($row = $ultimasSaidas->fetch_assoc()): ?>

                <tr>

                    <td>
                        <?= escapar($row['produto']) ?>
                    </td>

                    <td>
                        <?= (int)$row['quantidade'] ?>
                    </td>

                    <td>
                        <?= date('d/m/Y H:i', strtotime($row['data'])) ?>
                    </td>

                </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="3">
                        Nenhuma saída registrada.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</div>

</body>
</html>