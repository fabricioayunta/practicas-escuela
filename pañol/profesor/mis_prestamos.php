<?php
session_start();

if (!isset($_SESSION["panol_id_usuario"]) || ($_SESSION["panol_id_rol"] ?? 0) != 2) {
    header("Location: ../index.php");
    exit();
}

require_once __DIR__ . "/../conexion/conexion.php";
require_once __DIR__ . "/../includes/funciones_panol.php";

$id_usuario = (int)$_SESSION["panol_id_usuario"];

$stmt = mysqli_prepare(
    $conexion,
    "SELECT p.*, a.nombre AS articulo
     FROM prestamos_articulos p
     INNER JOIN articulos a
        ON p.id_articulo = a.id_articulo
     WHERE p.id_usuario = ?
     ORDER BY FIELD(p.estado, 'Por retirar', 'Pendiente', 'Devuelto', 'Cancelado'), p.fecha_prestamo DESC"
);

mysqli_stmt_bind_param($stmt, "i", $id_usuario);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);

$ok    = $_GET["ok"] ?? "";
$token = token_formulario("panol_csrf_token");

$titulo = "Mis préstamos";
$menu   = "profesor";

include __DIR__ . "/../includes/cabecera.php";
?>

<div class="encabezado-pagina">
    <h1>Mis préstamos</h1>
    <p>Estos son los artículos que usted pidió.</p>
</div>

<?php if ($ok === "creado") { ?>
    <div class="alerta alerta-exito">Su pedido se registró correctamente. Retire el artículo con el EMATP.</div>
<?php } elseif ($ok === "cancelado") { ?>
    <div class="alerta alerta-exito">Su pedido se canceló.</div>
<?php } ?>

<div class="barra-acciones">
    <a class="btn btn-exito" href="articulos.php">+ Pedir un artículo</a>
    <a class="btn btn-secundario" href="inicio.php">← Volver al inicio</a>
</div>

<div class="tabla-responsive">
    <table class="tabla-prestamos">
        <thead>
            <tr>
                <th>N.º</th>
                <th>Artículo</th>
                <th>Cantidad</th>
                <th>Fechas</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>

        <?php if (mysqli_num_rows($resultado) === 0) { ?>
            <tr>
                <td class="sin-datos" colspan="6">Todavía no pidió ningún artículo.</td>
            </tr>
        <?php } ?>

        <?php while ($fila = mysqli_fetch_assoc($resultado)) { ?>
            <tr>
                <td><?php echo e($fila["id_prestamo"]); ?></td>
                <td>
                    <strong><?php echo e($fila["articulo"]); ?></strong>
                    <?php if (!empty($fila["observaciones"])) { ?>
                        <br><small><?php echo e($fila["observaciones"]); ?></small>
                    <?php } ?>
                </td>
                <td><?php echo e($fila["cantidad"]); ?></td>
                <td>
                    <small>
                        Pedido: <?php echo fecha_prestamo($fila["fecha_prestamo"]); ?>
                        <?php if ($fila["fecha_retiro"] !== null) { ?>
                            <br>Retiro: <?php echo fecha_prestamo($fila["fecha_retiro"]); ?>
                        <?php } ?>
                        <?php if ($fila["fecha_devolucion"] !== null) { ?>
                            <br>Devolución: <?php echo fecha_prestamo($fila["fecha_devolucion"]); ?>
                        <?php } ?>
                    </small>
                </td>
                <td>
                    <span class="estado <?php echo clase_estado_prestamo($fila["estado"]); ?>">
                        <?php echo e(texto_estado_prestamo($fila["estado"])); ?>
                    </span>
                    <?php if ($fila["condicion_devolucion"] === "Con daños") { ?>
                        <br><span class="estado fuera-servicio" style="margin-top:6px;">Con daños</span>
                        <?php if (!empty($fila["detalle_devolucion"])) { ?>
                            <br><small><?php echo nl2br(e($fila["detalle_devolucion"])); ?></small>
                        <?php } ?>
                    <?php } ?>
                </td>
                <td>
                    <?php if ($fila["estado"] === "Por retirar") { ?>
                        <form action="cancelar_pedido.php" method="POST"
                              onsubmit="return confirm('¿Cancelar este pedido?');">
                            <input type="hidden" name="csrf_token" value="<?php echo e($token); ?>">
                            <input type="hidden" name="id_prestamo" value="<?php echo (int)$fila["id_prestamo"]; ?>">
                            <button type="submit" class="btn-peligro btn-chico">Cancelar pedido</button>
                        </form>
                    <?php } else { ?>
                        —
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>

        </tbody>
    </table>
</div>

<?php include __DIR__ . "/../includes/pie.php"; ?>
