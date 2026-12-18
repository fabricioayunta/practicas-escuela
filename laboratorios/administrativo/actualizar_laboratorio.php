<?php

session_start();

/* Verificar sesión y rol de administrador */
if (
    !isset($_SESSION["id_usuario"]) ||
    !isset($_SESSION["id_rol"]) ||
    (int)$_SESSION["id_rol"] !== 1
) {
    header("Location: ../index.php");
    exit();
}

/* Conexión a la base de datos */
require_once("../conexion/conexion.php");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: laboratorios.php");
    exit();
}

if (
    !isset($_SESSION["csrf_token"]) ||
    !is_string($_SESSION["csrf_token"]) ||
    !isset($_POST["csrf_token"]) ||
    !is_string($_POST["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    mostrar_error("El formulario venció o no es válido. Vuelva a abrir la edición del laboratorio.");
}

/* Obtener y validar ID */
$id = filter_input(
    INPUT_POST,
    "id_laboratorio",
    FILTER_VALIDATE_INT
);

/* Validar ID */
if ($id === false || $id === null || $id <= 0) {
    mostrar_error("ID de laboratorio inválido.");
}

/* Obtener, limpiar y validar el nombre (por ejemplo "Laboratorio 7") */
$nombre = $_POST["nombre"] ?? null;
$error  = validar_nombre_laboratorio($nombre);

if ($error !== "") {
    mostrar_error($error);
}

/* Preparar consulta */
$stmt = mysqli_prepare(
    $conexion,
    "UPDATE laboratorios
     SET nombre = ?
     WHERE id_laboratorio = ?"
);

if (!$stmt) {
    error_log(mysqli_error($conexion));
    mostrar_error("Error al preparar la consulta.");
}

/* Vincular parámetros */
if (!mysqli_stmt_bind_param($stmt, "si", $nombre, $id)) {
    error_log(mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    mostrar_error("No se pudieron validar los datos del laboratorio.");
}

/* Ejecutar actualización */
if (!mysqli_stmt_execute($stmt)) {
    $codigo = mysqli_stmt_errno($stmt);
    error_log(mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);

    if ($codigo == 1062) {
        mostrar_error("Ya existe un laboratorio con ese nombre.");
    }

    mostrar_error("No se pudo actualizar el laboratorio por un error de base de datos.");
}

mysqli_stmt_close($stmt);

/* Volver al listado */
header("Location: laboratorios.php?ok=editado");
exit();

?>
