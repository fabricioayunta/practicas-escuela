<?php
/* Registrar la devolución de un insumo (en condiciones o con daños) (EMATP). El código está en includes/pagina_devolucion.php */
session_start();

if (!isset($_SESSION["pi_id_usuario"]) || (int)($_SESSION["pi_id_rol"] ?? 0) !== 3) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . "/../conexion/conexion.php";

$menu = "ematp";

require __DIR__ . "/../includes/pagina_devolucion.php";
