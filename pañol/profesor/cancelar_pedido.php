<?php
session_start();

/* Verificar sesión y rol de profesor */
if (!isset($_SESSION["panol_id_usuario"]) || (int)($_SESSION["panol_id_rol"] ?? 0) !== 2) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . "/../conexion/conexion.php";
require_once __DIR__ . "/../includes/funciones_panol.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: mis_prestamos.php");
    exit();
}

if (!token_valido("panol_csrf_token")) {
    mostrar_error("El formulario venció o no es válido. Vuelva a abrir sus préstamos.", "mis_prestamos.php");
}

$id = filter_var($_POST["id_prestamo"] ?? "", FILTER_VALIDATE_INT);

if ($id === false || $id <= 0) {
    mostrar_error("Pedido inválido.", "mis_prestamos.php");
}

/* Solo puede cancelar sus propios pedidos y mientras no los haya retirado */
if (!cancelar_pedido($conexion, $id, (int)$_SESSION["panol_id_usuario"])) {
    mostrar_error("No se pudo cancelar el pedido. Solo se pueden cancelar los pedidos propios que todavía no se retiraron.", "mis_prestamos.php");
}

header("Location: mis_prestamos.php?ok=cancelado");
exit();
