<?php
session_start();

if (!isset($_SESSION["id_usuario"]) || (int)($_SESSION["id_rol"] ?? 0) !== 1) {
    header("Location: ../index.php");
    exit();
}

require_once "../conexion/conexion.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: crear_computadora.php");
    exit();
}

/* Token de seguridad del formulario */
verificar_csrf();

$id_lab = filter_input(INPUT_POST, "id_laboratorio", FILTER_VALIDATE_INT);

/* Validar y guardar (misma regla para el administrativo y el EMATP) */
$error = agregar_computadora($conexion, $id_lab, $_POST["numero_pc"] ?? null);

if ($error !== "") {
    mostrar_error($error);
}

header("Location: computadoras.php?laboratorio=" . (int)$id_lab . "&ok=creada");
exit();