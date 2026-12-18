<?php
/*
|--------------------------------------------------------------------------
| FUNCIONES PROPIAS DE MÁQUINAS DE IMPRESIÓN 3D
|--------------------------------------------------------------------------
| Las funciones generales están en laboratorios/includes/funciones.php
| (ahí también están los estados de préstamo, que son los mismos que en
| Herramientas).
|
| Préstamo de insumo (prestamos_insumos):
|   fecha_pedido  -> cuándo lo pidió un profesor desde el sitio
|                    (vacía si el EMATP o el administrativo lo entregó en el momento)
|   fecha_entrega -> cuándo se lo llevó (vacía mientras está "Por retirar")
|   fecha_devolucion_estimada -> hasta cuándo lo tiene
|   fecha_devolucion          -> cuándo lo devolvió de verdad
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
   Registra un préstamo de insumo. Devuelve "" si salió bien o el mensaje de error.
   $fecha_entrega  -> cuándo se entregó ("" = ahora)
   $fecha_estimada -> hasta cuándo lo tiene ("" = sin fecha)
   $retirado = true  -> el EMATP o el administrativo se lo entrega en el momento (Pendiente)
   $retirado = false -> pedido de un profesor desde el sitio (Por retirar)
*/
function registrar_prestamo_insumo($conexion, $insumo, $cantidad, $persona, $observaciones, $id_usuario, $fecha_entrega = "", $fecha_estimada = "", $retirado = true)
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

    if ($retirado) {
        $sql = "INSERT INTO prestamos_insumos
                    (insumo, cantidad, persona, fecha_entrega, fecha_devolucion_estimada, estado, observaciones, id_usuario)
                VALUES
                    (?, ?, ?, COALESCE(?, NOW()), ?, 'Pendiente', ?, ?)";
    } else {
        /* Pedido: todavía no se entregó, así que la fecha de entrega queda vacía */
        $sql = "INSERT INTO prestamos_insumos
                    (insumo, cantidad, persona, fecha_pedido, fecha_entrega, fecha_devolucion_estimada, estado, observaciones, id_usuario)
                VALUES
                    (?, ?, ?, NOW(), ?, ?, 'Por retirar', ?, ?)";
        $fecha_entrega = null;
    }

    $stmt = mysqli_prepare($conexion, $sql);

    if (!$stmt) {
        error_log(mysqli_error($conexion));
        return "No se pudo guardar el préstamo.";
    }

    mysqli_stmt_bind_param($stmt, "sissssi", $insumo, $cantidad, $persona, $fecha_entrega, $fecha_estimada, $observaciones, $id_usuario);

    $ok = mysqli_stmt_execute($stmt);

    if (!$ok) {
        error_log(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    return $ok ? "" : "No se pudo guardar el préstamo.";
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

/*
   Celda "Fechas" de las tablas: pedido, entrega, hasta cuándo lo tiene y
   devolución, solo las que hay. Devuelve HTML ya escapado.
*/
function celda_fechas_insumo($fila)
{
    $lineas = [];

    if (!empty($fila["fecha_pedido"])) {
        $lineas[] = "Pedido: " . fecha_prestamo($fila["fecha_pedido"]);
    }

    if (!empty($fila["fecha_entrega"])) {
        $lineas[] = "Entrega: " . fecha_prestamo($fila["fecha_entrega"]);
    } elseif ($fila["estado"] === "Por retirar") {
        $lineas[] = "Todavía no lo retiró";
    }

    if (!empty($fila["fecha_devolucion_estimada"]) && in_array($fila["estado"], ["Pendiente", "Devuelto"], true)) {
        $lineas[] = "Devolver antes de: " . fecha_prestamo($fila["fecha_devolucion_estimada"]);
    }

    if (!empty($fila["fecha_devolucion"])) {
        $lineas[] = "Devolución: " . fecha_prestamo($fila["fecha_devolucion"]);
    }

    $html = "<small>" . implode("<br>", $lineas) . "</small>";

    if (
        $fila["estado"] === "Pendiente" &&
        !empty($fila["fecha_devolucion_estimada"]) &&
        strtotime($fila["fecha_devolucion_estimada"]) < time()
    ) {
        $html .= '<br><span class="estado fuera-servicio" style="margin-top:6px;">Vencido</span>';
    }

    return $html;
}

/*
   Celda "Estado": el estado y, si ya volvió, en qué condiciones y qué se dañó.
   Devuelve HTML ya escapado.
*/
function celda_estado_insumo($fila)
{
    $html = '<span class="estado ' . clase_estado_prestamo($fila["estado"]) . '">'
          . e(texto_estado_prestamo($fila["estado"])) . '</span>';

    if ($fila["estado"] === "Devuelto" && !empty($fila["condicion_devolucion"])) {
        $clase = $fila["condicion_devolucion"] === "Con daños" ? "fuera-servicio" : "operativa";
        $html .= '<br><span class="estado ' . $clase . '" style="margin-top:6px;">'
               . e($fila["condicion_devolucion"]) . '</span>';
    }

    if (!empty($fila["detalle_devolucion"])) {
        $html .= '<br><small>' . nl2br(e($fila["detalle_devolucion"])) . '</small>';
    }

    return $html;
}

/* Datos de un préstamo de insumo (null si no existe) */
function prestamo_insumo($conexion, $id_prestamo)
{
    $stmt = mysqli_prepare($conexion, "SELECT * FROM prestamos_insumos WHERE id_prestamo = ?");

    if (!$stmt) {
        error_log(mysqli_error($conexion));
        return null;
    }

    mysqli_stmt_bind_param($stmt, "i", $id_prestamo);
    mysqli_stmt_execute($stmt);
    $fila = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return $fila ?: null;
}

/* Ejecuta una consulta sobre un préstamo y dice si cambió exactamente una fila */
function cambiar_un_prestamo_insumo($conexion, $sql, $tipos, ...$valores)
{
    $stmt = mysqli_prepare($conexion, $sql);

    if (!$stmt) {
        error_log(mysqli_error($conexion));
        return false;
    }

    mysqli_stmt_bind_param($stmt, $tipos, ...$valores);
    $ok = mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) === 1;
    mysqli_stmt_close($stmt);

    return $ok;
}

/* El profesor ya se llevó el pedido: pasa a pendiente de devolución */
function marcar_retirado_insumo($conexion, $id_prestamo)
{
    return cambiar_un_prestamo_insumo(
        $conexion,
        "UPDATE prestamos_insumos
         SET estado = 'Pendiente', fecha_entrega = NOW()
         WHERE id_prestamo = ? AND estado = 'Por retirar'",
        "i",
        $id_prestamo
    );
}

/*
   Anula un pedido que todavía no se retiró.
   Si se indica $id_usuario, solo puede anular sus propios pedidos (profesor).
*/
function cancelar_pedido_insumo($conexion, $id_prestamo, $id_usuario = null)
{
    if ($id_usuario === null) {
        return cambiar_un_prestamo_insumo(
            $conexion,
            "UPDATE prestamos_insumos
             SET estado = 'Cancelado'
             WHERE id_prestamo = ? AND estado = 'Por retirar'",
            "i",
            $id_prestamo
        );
    }

    return cambiar_un_prestamo_insumo(
        $conexion,
        "UPDATE prestamos_insumos
         SET estado = 'Cancelado'
         WHERE id_prestamo = ? AND id_usuario = ? AND estado = 'Por retirar'",
        "ii",
        $id_prestamo,
        $id_usuario
    );
}

/*
   Registra la devolución de un insumo pendiente, indicando si volvió en
   condiciones o con daños (en ese caso hay que contar qué pasó).
   La fecha real queda aparte de la estimada.
   Devuelve "" si salió bien o el mensaje de error.
*/
function devolver_prestamo_insumo($conexion, $id_prestamo, $condicion, $detalle)
{
    $error = error_devolucion($condicion, $detalle);

    if ($error !== "") {
        return $error;
    }

    $detalle = $detalle === "" ? null : $detalle;

    $ok = cambiar_un_prestamo_insumo(
        $conexion,
        "UPDATE prestamos_insumos
         SET estado = 'Devuelto', fecha_devolucion = NOW(),
             condicion_devolucion = ?, detalle_devolucion = ?
         WHERE id_prestamo = ? AND estado = 'Pendiente'",
        "ssi",
        $condicion,
        $detalle,
        $id_prestamo
    );

    return $ok ? "" : "No se pudo registrar la devolución. Puede que ya se haya registrado.";
}

/* Borra un préstamo (solo el administrativo) */
function eliminar_prestamo_insumo($conexion, $id_prestamo)
{
    return cambiar_un_prestamo_insumo(
        $conexion,
        "DELETE FROM prestamos_insumos WHERE id_prestamo = ?",
        "i",
        $id_prestamo
    );
}

/*
   Listado de préstamos para el administrativo y el EMATP, con filtros.
   Devuelve el resultado de la consulta o null si falló.
*/
function listar_prestamos_insumos($conexion, $estado, $buscar)
{
    $filtro     = " WHERE 1=1 ";
    $parametros = [];
    $tipos      = "";

    if ($estado === "Con daños") {
        $filtro .= " AND p.condicion_devolucion = 'Con daños'";
    } elseif (in_array($estado, ["Por retirar", "Pendiente", "Devuelto", "Cancelado"], true)) {
        $filtro      .= " AND p.estado = ?";
        $parametros[] = $estado;
        $tipos       .= "s";
    }

    if ($buscar !== "") {
        $filtro      .= " AND (p.persona LIKE ? OR p.insumo LIKE ?)";
        $like         = "%" . $buscar . "%";
        $parametros[] = $like;
        $parametros[] = $like;
        $tipos       .= "ss";
    }

    /* Primero lo que hay que entregar, después lo que hay que recibir */
    $stmt = mysqli_prepare(
        $conexion,
        "SELECT p.*, u.nombre, u.apellido
         FROM prestamos_insumos p
         INNER JOIN usuarios u
             ON p.id_usuario = u.id_usuario
         $filtro
         ORDER BY FIELD(p.estado, 'Por retirar', 'Pendiente', 'Devuelto', 'Cancelado'),
                  COALESCE(p.fecha_entrega, p.fecha_pedido) DESC,
                  p.id_prestamo DESC"
    );

    if (!$stmt) {
        error_log(mysqli_error($conexion));
        return null;
    }

    if ($tipos !== "") {
        mysqli_stmt_bind_param($stmt, $tipos, ...$parametros);
    }

    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);
    mysqli_stmt_close($stmt);

    return $resultado;
}
