<?php
/* El profesor cancela un pedido suyo que todavía no retiró */
session_start();

if (!isset($_SESSION["pi_id_usuario"]) || (int)($_SESSION["pi_id_rol"] ?? 0) !== 2) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . "/../conexion/conexion.php";
require_once __DIR__ . "/../includes/funciones_pi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: mis_prestamos.php");
    exit();
}

if (!token_valido("pi_csrf_token")) {
    mostrar_error("El formulario venció o no es válido. Vuelva a abrir sus préstamos.", "mis_prestamos.php");
}

$id = filter_var($_POST["id_prestamo"] ?? "", FILTER_VALIDATE_INT);

if ($id === false || $id <= 0) {
    mostrar_error("Pedido inválido.", "mis_prestamos.php");
}

if (!cancelar_pedido_insumo($conexion, $id, (int)$_SESSION["pi_id_usuario"])) {
    mostrar_error("No se pudo cancelar el pedido. Puede que ya lo haya retirado.", "mis_prestamos.php");
}

header("Location: mis_prestamos.php?ok=cancelado");
exit();
