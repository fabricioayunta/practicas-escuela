<?php
/*
|--------------------------------------------------------------------------
| CONEXIÓN A LA BASE DE DATOS
|--------------------------------------------------------------------------
| La usan los tres módulos (impresion3d y pañol incluyen este archivo).
|
| Los datos del servidor van en credenciales.php, en esta misma carpeta, y no
| acá: este archivo está en GitHub y ese no (ver credenciales.ejemplo.php).
| Si credenciales.php no existe, se usan los datos locales de XAMPP.
*/

$servidor   = "localhost";
$usuario    = "root";
$contrasena = "";
$base_datos = "inventariocomputadorasA";

if (is_file(__DIR__ . "/credenciales.php")) {
    require __DIR__ . "/credenciales.php";
}

/*
   PHP 8.1 o superior lanza excepciones cuando falla una consulta.
   El sistema está pensado para revisar los errores a mano y mostrar
   mensajes claros, por eso se desactivan esas excepciones.
*/
mysqli_report(MYSQLI_REPORT_OFF);

$conexion = mysqli_connect($servidor, $usuario, $contrasena, $base_datos);

if (!$conexion) {
    error_log("Error de conexión a MySQL: " . mysqli_connect_error());
    die("No se pudo conectar con la base de datos. Verifique que MySQL esté encendido y que la base se llame «" . htmlspecialchars($base_datos, ENT_QUOTES, "UTF-8") . "».");
}

if (!mysqli_set_charset($conexion, "utf8mb4")) {
    error_log("No se pudo establecer el charset utf8mb4: " . mysqli_error($conexion));
    die("No se pudo configurar la conexión con la base de datos.");
}

/* Funciones de ayuda compartidas por todas las pantallas */
require_once __DIR__ . "/../includes/funciones.php";
