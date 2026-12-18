<?php
/*
|--------------------------------------------------------------------------
| FUNCIONES PROPIAS DE MÁQUINAS DE IMPRESIÓN 3D
|--------------------------------------------------------------------------
| Las funciones generales están en laboratorios/includes/funciones.php
*/

/*
   Une la fecha (AAAA-MM-DD) y la hora (HH:MM) de un formulario.
   Devuelve "AAAA-MM-DD HH:MM:00", "" si la fecha vino vacía, o false si no es válida.
*/
function fecha_hora_formulario($fecha, $hora)
{
    $fecha = trim((string)$fecha);
    $hora  = trim((string)$hora);

    if ($fecha === "") {
        return "";
    }

    $valor = DateTime::createFromFormat("!Y-m-d H:i", $fecha . " " . ($hora === "" ? "00:00" : $hora));

    if (!$valor || $valor->format("Y-m-d H:i") !== $fecha . " " . ($hora === "" ? "00:00" : $hora)) {
        return false;
    }

    return $valor->format("Y-m-d H:i:00");
}

/*
   Registra una entrega de insumo. Devuelve "" si salió bien o el mensaje de error.
   $fecha_entrega  -> cuándo se entregó ("" = ahora)
   $fecha_estimada -> hasta cuándo lo tiene ("" = sin fecha, por ejemplo un pedido de profesor)
*/
function registrar_prestamo_insumo($conexion, $insumo, $cantidad, $persona, $observaciones, $id_usuario, $fecha_entrega = "", $fecha_estimada = "")
{
    if ($fecha_entrega === false) {
        return "La fecha de entrega no es válida.";
    }

    if ($fecha_estimada === false) {
        return "La fecha estimada de devolución no es válida.";
    }

    /* Sin fecha de entrega se usa la hora del servidor de la base (NOW()) */
    $fecha_entrega  = $fecha_entrega === "" ? null : $fecha_entrega;
    $fecha_estimada = $fecha_estimada === "" ? null : $fecha_estimada;

    if ($fecha_entrega !== null && $fecha_estimada !== null && $fecha_estimada < $fecha_entrega) {
        return "La fecha estimada de devolución no puede ser anterior a la entrega.";
    }

    if ($insumo === "" || mb_strlen($insumo) > 100) {
        return "Indique el insumo (hasta 100 caracteres).";
    }

    if ($cantidad === false || $cantidad < 1 || $cantidad > 9999) {
        return "La cantidad debe ser un número entre 1 y 9999.";
    }

    if ($persona === "" || mb_strlen($persona) > 100) {
        return "Indique a quién se le entrega (hasta 100 caracteres).";
    }

    if (mb_strlen($observaciones) > 255) {
        return "Las observaciones son demasiado largas.";
    }

    $stmt = mysqli_prepare(
        $conexion,
        "INSERT INTO prestamos_insumos
            (insumo, cantidad, persona, fecha_entrega, fecha_devolucion_estimada, estado, observaciones, id_usuario)
         VALUES
            (?, ?, ?, COALESCE(?, NOW()), ?, 'Pendiente', ?, ?)"
    );

    if (!$stmt) {
        error_log(mysqli_error($conexion));
        return "No se pudo guardar la entrega.";
    }

    mysqli_stmt_bind_param($stmt, "sissssi", $insumo, $cantidad, $persona, $fecha_entrega, $fecha_estimada, $observaciones, $id_usuario);

    $ok = mysqli_stmt_execute($stmt);

    if (!$ok) {
        error_log(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    return $ok ? "" : "No se pudo guardar la entrega.";
}

/*
   Celda "Devolver antes de": la fecha estimada, y si sigue pendiente
   y ya pasó, una marca de "Vencido". Devuelve HTML ya escapado.
*/
function celda_fecha_estimada($fila)
{
    $estimada = $fila["fecha_devolucion_estimada"] ?? null;

    if (empty($estimada)) {
        return "—";
    }

    $html = date("d/m/Y H:i", strtotime($estimada));

    if ($fila["estado"] === "Pendiente" && strtotime($estimada) < time()) {
        $html .= '<br><span class="estado fuera-servicio" style="margin-top:6px;">Vencido</span>';
    }

    return $html;
}

/* Registra la devolución de un insumo pendiente (la fecha real queda aparte de la estimada) */
function devolver_prestamo_insumo($conexion, $id_prestamo)
{
    $stmt = mysqli_prepare(
        $conexion,
        "UPDATE prestamos_insumos
         SET estado = 'Devuelto', fecha_devolucion = NOW()
         WHERE id_prestamo = ? AND estado = 'Pendiente'"
    );

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "i", $id_prestamo);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    return $ok;
}
