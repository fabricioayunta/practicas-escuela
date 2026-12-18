<?php
session_start();

if (!isset($_SESSION["panol_id_usuario"]) || (int)($_SESSION["panol_id_rol"] ?? 0) !== 1) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . "/../conexion/conexion.php";

/* Listado de préstamos y pedidos (pantalla compartida con el otro rol) */
$menu = "admin";

include __DIR__ . "/../includes/pagina_prestamos.php";
