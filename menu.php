<?php

$paginaAtual = basename($_SERVER['PHP_SELF']);

$itensBaixos = 0;

if (isset($conn)) {

    $consultaBaixo = $conn->query("
        SELECT COUNT(*) AS total 
        FROM produtos 
        WHERE quantidade <= 5
    ");

    if ($consultaBaixo) {
        $dadosBaixo = $consultaBaixo->fetch_assoc();
        $itensBaixos = (int)$dadosBaixo['total'];
    }
}

?>

<div class="sidebar">

    <div>

        <div class="logo">
            <span>ESTOQUE</span>
        </div>

        <div class="menu">

            <a href="index.php" class="<?= $paginaAtual === 'index.php' ? 'active' : '' ?>">
                <div class="menu-icon">▦</div>
                <span>Estoque</span>
            </a>

            <a href="produtos.php" class="<?= $paginaAtual === 'produtos.php' ? 'active' : '' ?>">
                <div class="menu-icon">＋</div>
                <span>Cadastrar Item</span>
            </a>

            <a href="historico.php" class="<?= $paginaAtual === 'historico.php' ? 'active' : '' ?>">
                <div class="menu-icon">↺</div>
                <span>Histórico</span>
            </a>

            <a href="relatorios.php" class="<?= $paginaAtual === 'relatorios.php' ? 'active' : '' ?>">
                <div class="menu-icon">!</div>
                <span>Relatórios</span>

                <?php if ($itensBaixos > 0): ?>
                    <div class="badge-alerta">!</div>
                <?php endif; ?>
            </a>

            <a href="exportar_excel.php">
                <div class="menu-icon">⇩</div>
                <span>Exportar Excel</span>
            </a>

        </div>

    </div>

    <div class="menu" style="padding-bottom:18px;">

        <a href="trocar_senha.php" class="<?= $paginaAtual === 'trocar_senha.php' ? 'active' : '' ?>">
            <div class="menu-icon">⚿</div>
            <span>Trocar Senha</span>
        </a>

        <a href="logout.php">
            <div class="menu-icon">⇠</div>
            <span>Sair</span>
        </a>

    </div>

</div>