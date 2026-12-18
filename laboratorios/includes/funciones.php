<?php
/*
|--------------------------------------------------------------------------
| FUNCIONES COMPARTIDAS
|--------------------------------------------------------------------------
*/

/* Escapa texto para mostrarlo de forma segura en HTML */
if (!function_exists("e")) {
    function e($valor)
    {
        return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
    }
}

/* Devuelve "activo" si la página actual está en la lista (para el menú) */
function activo($archivos)
{
    $actual = basename($_SERVER["SCRIPT_NAME"]);
    return in_array($actual, (array)$archivos, true) ? "activo" : "";
}

/* Cuenta registros: contar($conexion, "SELECT COUNT(*) AS total FROM ...") */
function contar($conexion, $sql)
{
    $resultado = mysqli_query($conexion, $sql);

    if (!$resultado) {
        return 0;
    }

    $fila = mysqli_fetch_assoc($resultado);

    return (int)($fila["total"] ?? 0);
}

/* Devuelve la clase CSS de un estado de ticket */
function clase_estado($estado)
{
    if ($estado === "Abierto") {
        return "abierto";
    }

    if ($estado === "Pendiente") {
        return "pendiente";
    }

    return "cerrado";
}

/*
   Muestra una pantalla de error clara, con un botón para volver,
   y detiene la ejecución.
*/
function mostrar_error($mensaje, $volver = "")
{
    $css = @file_get_contents(__DIR__ . "/../css/estilos.css");

    /* Favicon embebido: esta pantalla se usa desde carpetas distintas, así no depende de la ruta */
    $icono = @file_get_contents(__DIR__ . "/../img/favicon-32.png");
    $favicon = $icono ? '<link rel="icon" type="image/png" href="data:image/png;base64,' . base64_encode($icono) . '">' : '';

    if ($volver === "") {
        $botonVolver = '<a class="btn btn-secundario" href="javascript:history.back()">← Volver</a>';
    } else {
        $botonVolver = '<a class="btn btn-secundario" href="' . e($volver) . '">← Volver</a>';
    }

    echo '<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>Aviso</title>' . $favicon . '<style>' . $css . '</style></head><body class="sin-menu">';
    echo '<main class="contenedor contenedor-estrecho">';
    echo '<div class="tarjeta">';
    echo '<h1>No se pudo completar la acción</h1>';
    echo '<div class="alerta alerta-error">' . e($mensaje) . '</div>';
    echo '<div class="acciones-form">' . $botonVolver . '</div>';
    echo '</div></main></body></html>';
    exit();
}

/*
   Préstamos de Herramientas y de Máquinas de Impresión 3D. Los dos usan los mismos estados:
     Por retirar -> un profesor lo pidió desde el sitio y todavía no lo buscó
     Pendiente   -> ya se lo llevó: pendiente de devolución
     Devuelto    -> se devolvió (en condiciones o con daños)
     Cancelado   -> el pedido se anuló antes de retirarlo
*/

/* Condiciones posibles al devolver */
function condiciones_devolucion()
{
    return ["En condiciones", "Con daños"];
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

/* Fecha corta para las tablas: 07/10/2026 14:05 (o "—").
   Entre la fecha y la hora va un espacio que no se corta, así quedan en la misma línea. */
function fecha_prestamo($valor)
{
    return $valor ? date("d/m/Y", strtotime($valor)) . "&nbsp;" . date("H:i", strtotime($valor)) : "—";
}

/*
   Valida los datos de una devolución. Devuelve "" si están bien o el mensaje de error.
   Si algo vino roto hay que contar qué pasó.
*/
function error_devolucion($condicion, $detalle)
{
    if (!in_array($condicion, condiciones_devolucion(), true)) {
        return "Indique si volvió en condiciones o con daños.";
    }

    if ($condicion === "Con daños" && $detalle === "") {
        return "Cuente qué vino roto o dañado.";
    }

    if (mb_strlen($detalle) > 500) {
        return "La descripción de la devolución es demasiado larga (máximo 500 caracteres).";
    }

    return "";
}

/* Roles del sistema (tabla roles). Valen igual en los tres módulos */
function roles_sistema()
{
    return [1 => "Administrativo", 2 => "Profesor", 3 => "EMATP"];
}

/* Módulos del sistema (tabla modulos) */
function modulos_sistema()
{
    return [1 => "Mesa de Ayuda de Laboratorios", 2 => "Mesa de Ayuda de Máquinas de Impresión 3D", 3 => "Mesa de Ayuda de Herramientas"];
}

/* Filtra los módulos recibidos del formulario dejando solo los que existen */
function filtrar_modulos($recibidos)
{
    $validos = [];

    foreach ((array)$recibidos as $modulo) {
        $modulo = (int)$modulo;

        if (array_key_exists($modulo, modulos_sistema()) && !in_array($modulo, $validos, true)) {
            $validos[] = $modulo;
        }
    }

    return $validos;
}

/* Dibuja las casillas de módulos (marcando los indicados en $marcados) */
function casillas_modulos($marcados = [])
{
    echo '<fieldset><legend>Módulos a los que puede entrar</legend><div class="opciones" style="margin-bottom:14px;">';

    foreach (modulos_sistema() as $id => $nombre) {

        $marca = in_array($id, $marcados, true) ? " checked" : "";

        echo '<label class="opcion">';
        echo '<input type="checkbox" name="modulos[]" value="' . $id . '"' . $marca . '>';
        echo e($nombre);
        echo '</label>';
    }

    echo '</div></fieldset>';
}

/* Devuelve los id de los módulos a los que puede entrar un usuario */
function modulos_de_usuario($conexion, $id_usuario)
{
    $modulos = [];

    $stmt = mysqli_prepare($conexion, "SELECT id_modulo FROM usuarios_modulos WHERE id_usuario = ?");

    if (!$stmt) {
        return $modulos;
    }

    mysqli_stmt_bind_param($stmt, "i", $id_usuario);
    mysqli_stmt_execute($stmt);
    $resultado = mysqli_stmt_get_result($stmt);

    while ($fila = mysqli_fetch_assoc($resultado)) {
        $modulos[] = (int)$fila["id_modulo"];
    }

    mysqli_stmt_close($stmt);

    return $modulos;
}

/* Indica si un usuario puede entrar a un módulo */
function tiene_acceso($conexion, $id_usuario, $id_modulo)
{
    return in_array((int)$id_modulo, modulos_de_usuario($conexion, $id_usuario), true);
}

/*
   Reemplaza los módulos de un usuario por los indicados.
   Se usa dentro de una transacción: devuelve false si algo falló.
*/
function guardar_modulos_usuario($conexion, $id_usuario, $modulos)
{
    $stmt = mysqli_prepare($conexion, "DELETE FROM usuarios_modulos WHERE id_usuario = ?");

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "i", $id_usuario);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if (!$ok) {
        return false;
    }

    foreach ($modulos as $id_modulo) {

        $stmt = mysqli_prepare($conexion, "INSERT INTO usuarios_modulos (id_usuario, id_modulo) VALUES (?, ?)");

        if (!$stmt) {
            return false;
        }

        mysqli_stmt_bind_param($stmt, "ii", $id_usuario, $id_modulo);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        if (!$ok) {
            return false;
        }
    }

    return true;
}

/*
   Token de seguridad de los formularios.
   Cada módulo usa su propia clave de sesión, así cerrar sesión
   en un módulo no invalida los formularios abiertos en otro.
*/
function token_formulario($clave = "csrf_token")
{
    if (
        !isset($_SESSION[$clave]) ||
        !is_string($_SESSION[$clave]) ||
        strlen($_SESSION[$clave]) !== 64
    ) {
        $_SESSION[$clave] = bin2hex(random_bytes(32));
    }

    return $_SESSION[$clave];
}

function token_valido($clave = "csrf_token")
{
    return isset($_SESSION[$clave], $_POST["csrf_token"]) &&
        is_string($_SESSION[$clave]) &&
        is_string($_POST["csrf_token"]) &&
        hash_equals($_SESSION[$clave], $_POST["csrf_token"]);
}

/*
   Atajos para los formularios de Laboratorios (clave de sesión "csrf_token"):
   campo_csrf() va dentro del <form>, verificar_csrf() al inicio del script que lo recibe.
*/
function campo_csrf($clave = "csrf_token")
{
    return '<input type="hidden" name="csrf_token" value="' . e(token_formulario($clave)) . '">';
}

function verificar_csrf($volver = "", $clave = "csrf_token")
{
    if (!token_valido($clave)) {
        mostrar_error("El formulario venció o no es válido. Vuelva a abrir la pantalla e intente de nuevo.", $volver);
    }
}

/*
   Nombre de un laboratorio: letras, números y espacios (también guion, punto y º),
   hasta 50 caracteres, como "Laboratorio 7" o "Laboratorio Circular".
   Recibe el nombre por referencia y lo deja limpio (sin espacios repetidos).
   Devuelve "" si es válido o el mensaje de error.
*/
function validar_nombre_laboratorio(&$nombre)
{
    if (!is_string($nombre)) {
        return "El nombre del laboratorio no es válido.";
    }

    $nombre = trim(preg_replace('/\s+/u', ' ', $nombre) ?? "");

    if ($nombre === "") {
        return "El nombre del laboratorio es obligatorio.";
    }

    if (mb_strlen($nombre) > 50) {
        return "El nombre del laboratorio puede tener hasta 50 caracteres.";
    }

    if (!preg_match('/\A[\p{L}0-9][\p{L}0-9 .\-º°]*\z/u', $nombre)) {
        return "El nombre solo puede tener letras, números y espacios (también guion, punto o º), y debe empezar con una letra o un número.";
    }

    return "";
}

/*
   Agrega una computadora a un laboratorio (la usan el administrativo y el EMATP).
   $numeroIngresado es el texto del formulario (de 1 a 99).
   Devuelve "" si salió bien o el mensaje de error.
*/
function agregar_computadora($conexion, $id_laboratorio, $numeroIngresado)
{
    if ($id_laboratorio === false || $id_laboratorio === null || $id_laboratorio <= 0) {
        return "Debe elegir un laboratorio.";
    }

    if (!is_string($numeroIngresado) || !preg_match('/\A[0-9]{1,2}\z/', $numeroIngresado) || (int)$numeroIngresado < 1) {
        return "El número de computadora debe estar entre 1 y 99, sin comillas ni otros caracteres.";
    }

    $numero = (int)$numeroIngresado;

    $stmt = mysqli_prepare($conexion, "SELECT id_laboratorio FROM laboratorios WHERE id_laboratorio = ?");

    if (!$stmt) {
        error_log(mysqli_error($conexion));
        return "No se pudo validar el laboratorio.";
    }

    mysqli_stmt_bind_param($stmt, "i", $id_laboratorio);
    mysqli_stmt_execute($stmt);
    $existe = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$existe) {
        return "El laboratorio seleccionado no existe.";
    }

    mysqli_begin_transaction($conexion);

    $stmt = mysqli_prepare(
        $conexion,
        "INSERT INTO computadoras (id_laboratorio, numero_pc, estado) VALUES (?, ?, 'Alta')"
    );

    if (!$stmt) {
        error_log(mysqli_error($conexion));
        mysqli_rollback($conexion);
        return "No se pudo guardar la computadora.";
    }

    mysqli_stmt_bind_param($stmt, "ii", $id_laboratorio, $numero);

    if (!mysqli_stmt_execute($stmt)) {
        $codigo = mysqli_stmt_errno($stmt);
        mysqli_stmt_close($stmt);
        mysqli_rollback($conexion);

        return $codigo == 1062
            ? "Ya existe la PC " . $numero . " en ese laboratorio."
            : "No se pudo guardar la computadora.";
    }

    $id_computadora = mysqli_insert_id($conexion);
    mysqli_stmt_close($stmt);

    /* Ficha de componentes vacía (así después se puede completar y editar) */
    $stmt = mysqli_prepare($conexion, "INSERT INTO componentes (id_computadora) VALUES (?)");

    if (!$stmt) {
        mysqli_rollback($conexion);
        return "No se pudo guardar la computadora.";
    }

    mysqli_stmt_bind_param($stmt, "i", $id_computadora);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if (!$ok) {
        mysqli_rollback($conexion);
        return "No se pudo guardar la computadora.";
    }

    mysqli_commit($conexion);

    return "";
}

/*
   Elimina una computadora con sus componentes e historial
   (la usan el administrativo y el EMATP).
   No se elimina si tiene tickets abiertos o pendientes: perderían a qué PC se refieren.
   Devuelve "" si salió bien o el mensaje de error.
*/
function eliminar_computadora($conexion, $id_computadora)
{
    $stmt = mysqli_prepare(
        $conexion,
        "SELECT COUNT(*) AS total FROM tickets
         WHERE id_computadora = ? AND estado IN ('Abierto', 'Pendiente')"
    );

    if (!$stmt) {
        error_log(mysqli_error($conexion));
        return "Error al eliminar la computadora.";
    }

    mysqli_stmt_bind_param($stmt, "i", $id_computadora);
    mysqli_stmt_execute($stmt);
    $fila = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ((int)($fila["total"] ?? 0) > 0) {
        return "No se puede eliminar: la computadora tiene tickets abiertos o pendientes. Ciérrelos primero, o désela de baja si ya no funciona.";
    }

    mysqli_begin_transaction($conexion);

    $consultas = [
        "DELETE FROM componentes WHERE id_computadora = ?",
        "DELETE FROM historial_computadoras WHERE id_computadora = ?",
        "DELETE FROM computadoras WHERE id_computadora = ?",
    ];

    foreach ($consultas as $indice => $sql) {

        $stmt = mysqli_prepare($conexion, $sql);

        if (!$stmt) {
            mysqli_rollback($conexion);
            return "Error al eliminar la computadora.";
        }

        mysqli_stmt_bind_param($stmt, "i", $id_computadora);
        $ok = mysqli_stmt_execute($stmt);

        /* La última consulta tiene que haber borrado la computadora */
        if ($ok && $indice === count($consultas) - 1 && mysqli_stmt_affected_rows($stmt) === 0) {
            mysqli_stmt_close($stmt);
            mysqli_rollback($conexion);
            return "La computadora no existe.";
        }

        mysqli_stmt_close($stmt);

        if (!$ok) {
            mysqli_rollback($conexion);
            return "Error al eliminar la computadora.";
        }
    }

    mysqli_commit($conexion);

    return "";
}

/* Componentes que se pueden marcar en un ticket */
function componentes_internos()
{
    return ["Mother", "Procesador", "Memoria RAM", "Disco"];
}

function componentes_externos()
{
    return ["Monitor", "Teclado", "Mouse"];
}

/* Filtra una lista recibida del formulario dejando solo componentes permitidos */
function filtrar_componentes($recibidos)
{
    $permitidos = array_merge(componentes_internos(), componentes_externos());
    $validos    = [];

    foreach ((array)$recibidos as $componente) {
        if (in_array($componente, $permitidos, true) && !in_array($componente, $validos, true)) {
            $validos[] = $componente;
        }
    }

    return $validos;
}

/*
   Título del ticket: el comienzo de la descripción que escribió el profesor.
   (Los componentes son opcionales, así que no siempre hay de dónde sacarlo.)
*/
function titulo_ticket($descripcion)
{
    $texto = preg_replace('/\s+/u', ' ', trim($descripcion));

    return mb_strlen($texto) > 90 ? rtrim(mb_substr($texto, 0, 87)) . "..." : $texto;
}

/* Dibuja las casillas de componentes (marcando las indicadas en $marcados) */
function casillas_componentes($marcados = [])
{
    $grupos = [
        "Componentes internos" => componentes_internos(),
        "Componentes externos" => componentes_externos(),
    ];

    foreach ($grupos as $titulo => $lista) {

        echo '<fieldset><legend>' . e($titulo) . '</legend><div class="opciones" style="margin-bottom:14px;">';

        foreach ($lista as $componente) {

            $marca = in_array($componente, $marcados, true) ? " checked" : "";

            echo '<label class="opcion">';
            echo '<input type="checkbox" name="componentes[]" value="' . e($componente) . '"' . $marca . '>';
            echo e($componente);
            echo '</label>';
        }

        echo '</div></fieldset>';
    }
}
