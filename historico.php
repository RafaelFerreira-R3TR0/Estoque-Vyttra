<?php

include "auth.php";
verificarLogin();

include "conexao.php";

$result = $conn->query("
    SELECT 
        id,
        tipo,
        produto,
        quantidade,
        data
    FROM historico
    ORDER BY id DESC
");

$total = $result ? $result->num_rows : 0;

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>

<meta charset="UTF-8">
<title>Histórico</title>
<link rel="stylesheet" href="style.css">

</head>

<body>

<div class="app">

<?php include "menu.php"; ?>

<div class="content">

    <div class="topbar">

        <div class="page-title">
            HISTÓRICO
        </div>

        <div class="user-box">
            👤 <?= escapar($_SESSION['usuario_nome'] ?? 'admin') ?>
        </div>

    </div>

    <div class="table-info">
        <?= (int)$total ?> movimentações encontradas
    </div>

    <div class="table-wrapper">

        <table>

            <tr>
                <th>Tipo</th>
                <th>Produto</th>
                <th>Quantidade</th>
                <th>Data</th>
            </tr>

            <?php if ($result && $result->num_rows > 0): ?>

                <?php while($row = $result->fetch_assoc()): ?>

                <tr>

                    <td>

                        <?php if($row['tipo'] === 'ENTRADA'): ?>

                            <span class="tag pecas">
                                ENTRADA
                            </span>

                        <?php else: ?>

                            <span class="tag reagentes">
                                SAÍDA
                            </span>

                        <?php endif; ?>

                    </td>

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
                    <td colspan="4">
                        Nenhuma movimentação registrada.
                    </td>
                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

</div>

</body>
</html>