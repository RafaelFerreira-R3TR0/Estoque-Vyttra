<?php

include "auth.php";
verificarLogin();

include "conexao.php";

$result = $conn->query("
    SELECT 
        descricao,
        categoria,
        quantidade,
        lote,
        endereco,
        criado_em
    FROM produtos
    ORDER BY categoria ASC, descricao ASC
");

header("Content-Type: application/vnd.ms-excel; charset=UTF-8");
header("Content-Disposition: attachment; filename=estoque_completo.xls");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF";

?>

<table border="1">

    <tr>
        <th>Categoria</th>
        <th>Descrição</th>
        <th>Quantidade</th>
        <th>Lote</th>
        <th>Endereço</th>
        <th>Cadastrado em</th>
    </tr>

    <?php if ($result && $result->num_rows > 0): ?>

        <?php while($row = $result->fetch_assoc()): ?>

        <tr>

            <td>
                <?= escapar($row['categoria']) ?>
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

            <td>
                <?php if (!empty($row['criado_em'])): ?>
                    <?= date('d/m/Y H:i', strtotime($row['criado_em'])) ?>
                <?php endif; ?>
            </td>

        </tr>

        <?php endwhile; ?>

    <?php else: ?>

        <tr>
            <td colspan="6">
                Nenhum item encontrado.
            </td>
        </tr>

    <?php endif; ?>

</table>