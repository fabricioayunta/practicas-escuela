<?php
session_start();

if (!isset($_SESSION["panol_id_usuario"]) || (int)($_SESSION["panol_id_rol"] ?? 0) !== 1) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . "/../conexion/conexion.php";

/* Marcar un pedido como retirado o cancelarlo */
include __DIR__ . "/../includes/accion_pedido.php";
