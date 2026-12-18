<?php
session_start();

if (!isset($_SESSION["panol_id_usuario"]) || (int)($_SESSION["panol_id_rol"] ?? 0) !== 3) {
    header("Location: ../index.php");
    exit();
}

require_once "../conexion/conexion.php";

/* Marcar un pedido como retirado o cancelarlo */
include "../includes/accion_pedido.php";
