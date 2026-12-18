<?php
/*
   Acciones sobre un pedido "Por retirar" (administrativo y EMATP):
     accion = "retirado" -> ya se lo llevó: pasa a pendiente de devolución
     accion = "cancelar" -> se anula el pedido y se liberan las unidades
   La página que lo incluye ya verificó la sesión y el rol.
*/
require_once __DIR__ . "/funciones_panol.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: prestamos.php");
    exit();
}

if (!token_valido("panol_csrf_token")) {
    mostrar_error("El formulario venció o no es válido. Vuelva a abrir los préstamos.", "prestamos.php");
}

$id     = filter_var($_POST["id_prestamo"] ?? "", FILTER_VALIDATE_INT);
$accion = (string)($_POST["accion"] ?? "");

if ($id === false || $id <= 0 || !in_array($accion, ["retirado", "cancelar"], true)) {
    mostrar_error("Los datos enviados no son válidos.", "prestamos.php");
}

if ($accion === "retirado") {

    if (!marcar_retirado($conexion, $id)) {
        mostrar_error("No se pudo marcar como retirado. Puede que el pedido ya se haya retirado o cancelado.", "prestamos.php");
    }

    header("Location: prestamos.php?ok=retirado");
    exit();
}

if (!cancelar_pedido($conexion, $id)) {
    mostrar_error("No se pudo cancelar el pedido. Puede que ya se haya retirado o cancelado.", "prestamos.php");
}

header("Location: prestamos.php?ok=cancelado");
exit();
