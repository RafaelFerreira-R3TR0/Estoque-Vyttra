<?php

$servidor = "localhost";
$usuario = "estoque_user";
$senha = "SenhaForte@2026";
$banco = "estoque";

$conn = new mysqli($servidor, $usuario, $senha, $banco);

if ($conn->connect_error) {
    die("Erro ao conectar ao banco de dados.");
}

$conn->set_charset("utf8mb4");

?>