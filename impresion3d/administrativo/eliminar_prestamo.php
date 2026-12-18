<?php
/* Elimina un préstamo de insumo (solo el administrativo, por POST y con token) */
session_start();

if (!isset($_SESSION["pi_id_usuario"]) || (int)($_SESSION["pi_id_rol"] ?? 0) !== 1) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . "/../conexion/conexion.php";
require_once __DIR__ . "/../includes/funciones_pi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: prestamos.php");
    exit();
}

if (!token_valido("pi_csrf_token")) {
    mostrar_error("El formulario venció o no es válido. Vuelva a abrir los préstamos.", "prestamos.php");
}

$id = filter_var($_POST["id_prestamo"] ?? "", FILTER_VALIDATE_INT);

if ($id === false || $id <= 0) {
    mostrar_error("ID de préstamo inválido.", "prestamos.php");
}

if (!eliminar_prestamo_insumo($conexion, $id)) {
    mostrar_error("No se pudo eliminar el préstamo. Puede que ya se haya eliminado.", "prestamos.php");
}

header("Location: prestamos.php?ok=eliminado");
exit();
