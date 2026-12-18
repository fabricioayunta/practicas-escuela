<?php
/*
|--------------------------------------------------------------------------
| FUNCIONES PROPIAS DEL PAÑOL
|--------------------------------------------------------------------------
| Las funciones generales están en laboratorios/includes/funciones.php
|
| Estados de un préstamo (prestamos_articulos.estado):
|   Por retirar -> un profesor lo pidió desde el sitio y todavía no lo buscó
|   Pendiente   -> ya se lo llevó: pendiente de devolución
|   Devuelto    -> se devolvió (en condiciones o con daños)
|   Cancelado   -> el pedido se anuló antes de retirarlo
|
| "Por retirar" y "Pendiente" ocupan unidades del artículo: así dos
| profesores no pueden pedir la misma unidad.
*/

/* Estados que ocupan unidades del artículo */
function estados_ocupan_stock()
{
    return "'Por retirar', 'Pendiente'";
}

/* Condiciones posibles al devolver */
function condiciones_devolucion()
{
    return ["En condiciones", "Con daños"];
}

/*
   Disponibles = cantidad del artículo - lo prestado o reservado.
   Solo cuentan los artículos dados de alta.
*/
function sql_disponibles()
{
    return "SELECT
                       articulos.id_articulo,
                       articulos.nombre,
                       articulos.cantidad - COALESCE(SUM(prestamos_articulos.cantidad), 0) AS disponibles
                   FROM articulos
                   LEFT JOIN prestamos_articulos
                       ON prestamos_articulos.id_articulo = articulos.id_articulo
                       AND prestamos_articulos.estado IN (" . estados_ocupan_stock() . ")
                   WHERE articulos.estado = 'Alta'";
}

/* Lista de artículos que se pueden prestar (con al menos uno disponible) */
function articulos_disponibles($conexion)
{
    $articulos = [];

    $resultado = mysqli_query(
        $conexion,
        sql_disponibles() . " GROUP BY articulos.id_articulo, articulos.nombre, articulos.cantidad
                            HAVING disponibles > 0
                            ORDER BY articulos.nombre"
    );

    if (!$resultado) {
        error_log(mysqli_error($conexion));
        return $articulos;
    }

    while ($fila = mysqli_fetch_assoc($resultado)) {
        $articulos[] = $fila;
    }

    return $articulos;
}

/* Cuántos hay disponibles de un artículo (null si no existe o está de baja) */
function disponibles_de_articulo($conexion, $id_articulo)
{
    $stmt = mysqli_prepare(
        $conexion,
        sql_disponibles() . " AND articulos.id_articulo = ?
                            GROUP BY articulos.id_articulo, articulos.nombre, articulos.cantidad"
    );

    if (!$stmt) {
        error_log(mysqli_error($conexion));
        return null;
    }

    mysqli_stmt_bind_param($stmt, "i", $id_articulo);
    mysqli_stmt_execute($stmt);
    $fila = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return $fila ? (int)$fila["disponibles"] : null;
}

/* Unidades de un artículo que están prestadas o reservadas */
function unidades_ocupadas($conexion, $id_articulo)
{
    $stmt = mysqli_prepare(
        $conexion,
        "SELECT COALESCE(SUM(cantidad), 0) AS total
         FROM prestamos_articulos
         WHERE id_articulo = ? AND estado IN (" . estados_ocupan_stock() . ")"
    );

    if (!$stmt) {
        error_log(mysqli_error($conexion));
        return 0;
    }

    mysqli_stmt_bind_param($stmt, "i", $id_articulo);
    mysqli_stmt_execute($stmt);
    $fila = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    return (int)($fila["total"] ?? 0);
}

/*
   Registra un préstamo. Devuelve "" si salió bien o el mensaje de error.
   $retirado = true  -> el EMATP o el administrativo se lo entrega en el momento (Pendiente)
   $retirado = false -> pedido de un profesor desde el sitio (Por retirar)
*/
function registrar_prestamo_articulo($conexion, $id_articulo, $cantidad, $persona, $observaciones, $id_usuario, $retirado = true)
{
    if ($id_articulo <= 0) {
        return "Seleccione un artículo.";
    }

    if ($cantidad === false || $cantidad < 1) {
        return "La cantidad debe ser un número mayor a cero.";
    }

    if ($persona === "" || mb_strlen($persona) > 100) {
        return "Indique a quién se le presta (hasta 100 caracteres).";
    }

    if (mb_strlen($observaciones) > 255) {
        return "Las observaciones son demasiado largas.";
    }

    $disponibles = disponibles_de_articulo($conexion, $id_articulo);

    if ($disponibles === null) {
        return "El artículo no existe o está dado de baja.";
    }

    if ($cantidad > $disponibles) {
        return "Solo hay " . $disponibles . " unidad(es) disponible(s) de ese artículo.";
    }

    if ($retirado) {
        $sql = "INSERT INTO prestamos_articulos
                    (id_articulo, cantidad, persona, estado, fecha_retiro, observaciones, id_usuario)
                VALUES
                    (?, ?, ?, 'Pendiente', NOW(), ?, ?)";
    } else {
        $sql = "INSERT INTO prestamos_articulos
                    (id_articulo, cantidad, persona, estado, observaciones, id_usuario)
                VALUES
                    (?, ?, ?, 'Por retirar', ?, ?)";
    }

    $stmt = mysqli_prepare($conexion, $sql);

    if (!$stmt) {
        error_log(mysqli_error($conexion));
        return "No se pudo guardar el préstamo.";
    }

    mysqli_stmt_bind_param($stmt, "iissi", $id_articulo, $cantidad, $persona, $observaciones, $id_usuario);

    $ok = mysqli_stmt_execute($stmt);

    if (!$ok) {
        error_log(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    return $ok ? "" : "No se pudo guardar el préstamo.";
}

/* Datos de un préstamo, con el nombre del artículo (null si no existe) */
function prestamo_articulo($conexion, $id_prestamo)
{
    $stmt = mysqli_prepare(
        $conexion,
        "SELECT p.*, a.nombre AS articulo
         FROM prestamos_articulos p
         INNER JOIN articulos a ON a.id_articulo = p.id_articulo
         WHERE p.id_prestamo = ?"
    );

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

/* Ejecuta un UPDATE de un préstamo y dice si cambió una fila */
function actualizar_un_prestamo($conexion, $sql, $tipos, ...$valores)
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
function marcar_retirado($conexion, $id_prestamo)
{
    return actualizar_un_prestamo(
        $conexion,
        "UPDATE prestamos_articulos
         SET estado = 'Pendiente', fecha_retiro = NOW()
         WHERE id_prestamo = ? AND estado = 'Por retirar'",
        "i",
        $id_prestamo
    );
}

/*
   Anula un pedido que todavía no se retiró (libera las unidades).
   Si se indica $id_usuario, solo puede anular sus propios pedidos (profesor).
*/
function cancelar_pedido($conexion, $id_prestamo, $id_usuario = null)
{
    if ($id_usuario === null) {
        return actualizar_un_prestamo(
            $conexion,
            "UPDATE prestamos_articulos
             SET estado = 'Cancelado'
             WHERE id_prestamo = ? AND estado = 'Por retirar'",
            "i",
            $id_prestamo
        );
    }

    return actualizar_un_prestamo(
        $conexion,
        "UPDATE prestamos_articulos
         SET estado = 'Cancelado'
         WHERE id_prestamo = ? AND id_usuario = ? AND estado = 'Por retirar'",
        "ii",
        $id_prestamo,
        $id_usuario
    );
}

/*
   Registra la devolución de un préstamo pendiente, indicando si volvió
   en condiciones o con daños (en ese caso hay que contar qué pasó).
   Devuelve "" si salió bien o el mensaje de error.
*/
function devolver_prestamo_articulo($conexion, $id_prestamo, $condicion, $detalle)
{
    if (!in_array($condicion, condiciones_devolucion(), true)) {
        return "Indique si el artículo volvió en condiciones o con daños.";
    }

    if ($condicion === "Con daños" && $detalle === "") {
        return "Cuente qué vino roto o dañado.";
    }

    if (mb_strlen($detalle) > 500) {
        return "La descripción de la devolución es demasiado larga (máximo 500 caracteres).";
    }

    $detalle = $detalle === "" ? null : $detalle;

    $ok = actualizar_un_prestamo(
        $conexion,
        "UPDATE prestamos_articulos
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

/* Clase CSS de cada estado de préstamo */
function clase_estado_prestamo($estado)
{
    $clases = [
        "Por retirar" => "por-retirar",
        "Pendiente"   => "pendiente",
        "Devuelto"    => "abierto",
        "Cancelado"   => "cerrado",
    ];

    return $clases[$estado] ?? "cerrado";
}

/* Texto que se muestra para cada estado */
function texto_estado_prestamo($estado)
{
    return $estado === "Pendiente" ? "Pendiente de devolución" : $estado;
}

/* Fecha corta para las tablas: 07/10/2026 14:05 (o "—") */
function fecha_prestamo($valor)
{
    return $valor ? date("d/m/Y H:i", strtotime($valor)) : "—";
}

/*
   Listado de préstamos para el administrativo y el EMATP, con filtros.
   Devuelve el resultado de la consulta o null si falló.
*/
function listar_prestamos_articulos($conexion, $estado, $buscar)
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
        $filtro      .= " AND (p.persona LIKE ? OR a.nombre LIKE ?)";
        $like         = "%" . $buscar . "%";
        $parametros[] = $like;
        $parametros[] = $like;
        $tipos       .= "ss";
    }

    /* Primero lo que hay que entregar, después lo que hay que recibir */
    $stmt = mysqli_prepare(
        $conexion,
        "SELECT p.*, a.nombre AS articulo, u.nombre, u.apellido
         FROM prestamos_articulos p
         INNER JOIN articulos a
             ON p.id_articulo = a.id_articulo
         INNER JOIN usuarios u
             ON p.id_usuario = u.id_usuario
         $filtro
         ORDER BY FIELD(p.estado, 'Por retirar', 'Pendiente', 'Devuelto', 'Cancelado'), p.fecha_prestamo DESC"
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
