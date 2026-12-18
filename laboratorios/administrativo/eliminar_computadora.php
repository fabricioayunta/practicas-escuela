<?php
session_start();

if (!isset($_SESSION["id_usuario"]) || (int)($_SESSION["id_rol"] ?? 0) !== 1) {
    header("Location: ../index.php");
    exit();
}

require_once "../conexion/conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: computadoras.php");
    exit();
}

/* Token de seguridad del formulario */
verificar_csrf("computadoras.php");

$id     = filter_input(INPUT_POST, "id_computadora", FILTER_VALIDATE_INT);
$id_lab = (int)filter_input(INPUT_POST, "id_laboratorio", FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id <= 0) {
    mostrar_error("ID de computadora inválido.", "computadoras.php");
}

/* Misma regla para el administrativo y el EMATP */
$error = eliminar_computadora($conexion, $id);

if ($error !== "") {
    mostrar_error($error, "computadoras.php?laboratorio=" . $id_lab);
}

header("Location: computadoras.php?laboratorio=" . $id_lab . "&ok=eliminada");
exit();