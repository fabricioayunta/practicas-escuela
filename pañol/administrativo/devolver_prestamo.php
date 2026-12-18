<?php
session_start();

if (!isset($_SESSION["panol_id_usuario"]) || (int)($_SESSION["panol_id_rol"] ?? 0) !== 1) {
    header("Location: ../index.php");
    exit();
}

require_once "../conexion/conexion.php";

/* Registrar la devolución indicando cómo volvió el artículo */
$menu = "admin";

include "../includes/pagina_devolucion.php";
