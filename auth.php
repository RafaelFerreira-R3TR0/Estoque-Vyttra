<?php

include_once "seguranca.php";

iniciarSessaoSegura();
protegerHeaders();

function verificarLogin() {

    if (
        !isset($_SESSION['usuario_id']) ||
        !isset($_SESSION['usuario_nome']) ||
        !isset($_SESSION['usuario_nivel'])
    ) {
        header("Location: login.php");
        exit;
    }
}

?>