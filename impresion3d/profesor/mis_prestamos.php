<?php
session_start();

if (!isset($_SESSION["pi_id_usuario"]) || ($_SESSION["pi_id_rol"] ?? 0) != 2) {
    header("Location: ../index.php");
    exit();
}

require_once "../conexion/conexion.php";
require_once "../includes/funciones_pi.php";

$id_usuario = (int)$_SESSION["pi_id_usuario"];

$stmt = mysqli_prepare(
    $conexion,
    "SELECT *
     FROM prestamos_insumos
     WHERE id_usuario = ?
     ORDER BY FIELD(estado, 'Por retirar', 'Pendiente', 'Devuelto', 'Cancelado'),
              COALESCE(fecha_entrega, fecha_pedido) DESC,
              id_prestamo DESC"
);

mysqli_stmt_bind_param($stmt, "i", $id_usuario);
mysqli_stmt_execute($stmt);
$resultado = mysqli_stmt_get_result($stmt);

$ok    = $_GET["ok"] ?? "";
$token = token_formulario("pi_csrf_token");

$titulo = "Mis préstamos";
$menu   = "profesor";

include "../includes/cabecera.php";
?>

<div class="encabezado-pagina">
    <h1>Mis préstamos</h1>
    <p>Estos son los insumos que usted pidió.</p>
</div>

<?php if ($ok === "creado") { ?>
    <div class="alerta alerta-exito">Su pedido se registró. Queda <strong>por retirar</strong> hasta que lo busque con el EMATP.</div>
<?php } elseif ($ok === "cancelado") { ?>
    <div class="alerta alerta-exito">El pedido se canceló.</div>
<?php } ?>

<div class="barra-acciones">
    <a class="btn btn-exito" href="crear_prestamo.php">+ Pedir un insumo</a>
    <a class="btn btn-secundario" href="inicio.php">← Volver al inicio</a>
</div>

<div class="tabla-responsive">
    <table class="tabla-prestamos">
        <thead>
            <tr>
                <th>N.º</th>
                <th>Insumo</th>
                <th>Cantidad</th>
                <th>Fechas</th>
                <th>Estado</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>

        <?php if (mysqli_num_rows($resultado) === 0) { ?>
            <tr>
                <td class="sin-datos" colspan="6">Todavía no pidió ningún insumo.</td>
            </tr>
        <?php } ?>

        <?php while ($fila = mysqli_fetch_assoc($resultado)) { ?>
            <tr>
                <td><?php echo e($fila["id_prestamo"]); ?></td>
                <td>
                    <strong><?php echo e($fila["insumo"]); ?></strong>
                    <?php if (!empty($fila["observaciones"])) { ?>
                        <br><small><?php echo e($fila["observaciones"]); ?></small>
                    <?php } ?>
                </td>
                <td><?php echo e($fila["cantidad"]); ?></td>
                <td><?php echo celda_fechas_insumo($fila); ?></td>
                <td><?php echo celda_estado_insumo($fila); ?></td>
                <td>
                    <?php if ($fila["estado"] === "Por retirar") { ?>
                        <div class="acciones">
                            <form action="cancelar_pedido.php" method="POST"
                                  onsubmit="return confirm('¿Cancelar este pedido?');">
                                <input type="hidden" name="csrf_token" value="<?php echo e($token); ?>">
                                <input type="hidden" name="id_prestamo" value="<?php echo (int)$fila["id_prestamo"]; ?>">
                                <button type="submit" class="btn-peligro btn-chico">Cancelar pedido</button>
                            </form>
                        </div>
                    <?php } else { ?>
                        —
                    <?php } ?>
                </td>
            </tr>
        <?php } ?>

        </tbody>
    </table>
</div>

<?php include "../includes/pie.php"; ?>
