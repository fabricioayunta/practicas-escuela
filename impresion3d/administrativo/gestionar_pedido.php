<?php
/* Marcar un pedido como retirado o cancelarlo (administrativo). El código está en includes/accion_pedido.php */
session_start();

if (!isset($_SESSION["pi_id_usuario"]) || (int)($_SESSION["pi_id_rol"] ?? 0) !== 1) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . "/../conexion/conexion.php";

$menu = "admin";

require __DIR__ . "/../includes/accion_pedido.php";
