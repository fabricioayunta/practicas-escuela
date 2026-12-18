<?php
/*
   Pantalla "Préstamos de insumos" del administrativo y del EMATP.
   La página que la incluye ya verificó la sesión y el rol, y definió $menu.

   Acciones según el estado:
     Por retirar -> "Ya lo retiró" o "Cancelar pedido"
     Pendiente   -> "Registrar devolución" (pide cómo volvió el insumo)
   El administrativo además puede eliminar un préstamo.
*/
require_once __DIR__ . "/funciones_pi.php";

$esAdmin = $menu === "admin";

$estadoElegido = $_GET["estado"] ?? "";
$buscar        = trim((string)($_GET["buscar"] ?? ""));

$resultado = listar_prestamos_insumos($conexion, $estadoElegido, $buscar);

if (!$resultado) {
    mostrar_error("No se pudieron cargar los préstamos.", "inicio.php");
}

$ok    = $_GET["ok"] ?? "";
$token = token_formulario("pi_csrf_token");

$filtrosEstado = [
    "Por retirar" => "Por retirar",
    "Pendiente"   => "Pendientes de devolución",
    "Devuelto"    => "Devueltos",
    "Con daños"   => "Devueltos con daños",
    "Cancelado"   => "Cancelados",
];

$mensajes = [
    "creado"    => "La entrega se registró correctamente.",
    "retirado"  => "Se registró que el pedido ya fue retirado. Ahora figura como pendiente de devolución.",
    "cancelado" => "El pedido se canceló.",
    "devuelto"  => "La devolución se registró correctamente.",
    "eliminado" => "El préstamo se eliminó correctamente.",
];

$titulo = "Préstamos de insumos";

include __DIR__ . "/cabecera.php";
?>

<div class="encabezado-pagina">
    <h1>Préstamos de insumos</h1>
    <p>Primero aparecen los pedidos por retirar y después los pendientes de devolución.</p>
</div>

<?php if (isset($mensajes[$ok])) { ?>
    <div class="alerta alerta-exito"><?php echo e($mensajes[$ok]); ?></div>
<?php } ?>

<div class="barra-acciones">
    <a class="btn btn-exito" href="crear_prestamo.php">+ Nueva entrega</a>
    <a class="btn btn-secundario" href="inicio.php">← Volver al inicio</a>
</div>

<div class="tarjeta">

    <form method="GET" class="filtros">

        <div class="campo">
            <label for="estado">Estado</label>
            <select id="estado" name="estado">
                <option value="">Todos</option>
                <?php foreach ($filtrosEstado as $valor => $texto) { ?>
                    <option value="<?php echo e($valor); ?>" <?php echo $estadoElegido === $valor ? "selected" : ""; ?>>
                        <?php echo e($texto); ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div class="campo">
            <label for="buscar">Persona o insumo</label>
            <input type="text" id="buscar" name="buscar" placeholder="Nombre de la persona o del insumo"
                   value="<?php echo e($buscar); ?>">
        </div>

        <button type="submit">Buscar</button>

        <?php if ($estadoElegido !== "" || $buscar !== "") { ?>
            <a class="btn btn-secundario" href="prestamos.php">Quitar filtros</a>
        <?php } ?>

    </form>

</div>

<div class="tabla-responsive">
    <table class="tabla-prestamos">
        <thead>
            <tr>
                <th>N.º</th>
                <th>Insumo</th>
                <th>Cantidad</th>
                <th>Entregado a</th>
                <th>Fechas</th>
                <th>Estado</th>
                <th>Registró</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>

        <?php if (mysqli_num_rows($resultado) === 0) { ?>
            <tr>
                <td class="sin-datos" colspan="8">No se encontraron préstamos.</td>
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
                <td><?php echo e($fila["persona"]); ?></td>
                <td><?php echo celda_fechas_insumo($fila); ?></td>
                <td><?php echo celda_estado_insumo($fila); ?></td>
                <td><?php echo e($fila["nombre"] . " " . $fila["apellido"]); ?></td>
                <td>
                    <div class="acciones">

                        <?php if ($fila["estado"] === "Por retirar") { ?>

                            <form action="gestionar_pedido.php" method="POST"
                                  onsubmit="return confirm('¿Confirmar que ya se llevó el pedido? Pasará a pendiente de devolución.');">
                                <input type="hidden" name="csrf_token" value="<?php echo e($token); ?>">
                                <input type="hidden" name="id_prestamo" value="<?php echo (int)$fila["id_prestamo"]; ?>">
                                <input type="hidden" name="accion" value="retirado">
                                <button type="submit" class="btn-exito btn-chico">Ya lo retiró</button>
                            </form>

                            <form action="gestionar_pedido.php" method="POST"
                                  onsubmit="return confirm('¿Cancelar este pedido?');">
                                <input type="hidden" name="csrf_token" value="<?php echo e($token); ?>">
                                <input type="hidden" name="id_prestamo" value="<?php echo (int)$fila["id_prestamo"]; ?>">
                                <input type="hidden" name="accion" value="cancelar">
                                <button type="submit" class="btn-peligro btn-chico">Cancelar pedido</button>
                            </form>

                        <?php } elseif ($fila["estado"] === "Pendiente") { ?>

                            <a class="btn btn-exito btn-chico"
                               href="devolver_prestamo.php?id=<?php echo (int)$fila["id_prestamo"]; ?>">Registrar devolución</a>

                        <?php } elseif (!$esAdmin) { ?>
                            —
                        <?php } ?>

                        <?php if ($esAdmin) { ?>
                            <form action="eliminar_prestamo.php" method="POST"
                                  onsubmit="return confirm('¿Seguro que desea eliminar este préstamo? No se puede deshacer.');">
                                <input type="hidden" name="csrf_token" value="<?php echo e($token); ?>">
                                <input type="hidden" name="id_prestamo" value="<?php echo (int)$fila["id_prestamo"]; ?>">
                                <button type="submit" class="btn-peligro btn-chico">Eliminar</button>
                            </form>
                        <?php } ?>

                    </div>
                </td>
            </tr>
        <?php } ?>

        </tbody>
    </table>
</div>

<?php include __DIR__ . "/pie.php"; ?>
