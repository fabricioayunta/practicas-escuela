<?php
/*
   Pantalla "Préstamos y devoluciones" del administrativo y del EMATP.
   La página que la incluye ya verificó la sesión y el rol, y definió $menu.

   Acciones según el estado:
     Por retirar -> "Ya lo retiró" o "Cancelar pedido"
     Pendiente   -> "Registrar devolución" (pide cómo volvió el artículo)
*/
require_once __DIR__ . "/funciones_panol.php";

$estadoElegido = $_GET["estado"] ?? "";
$buscar        = trim((string)($_GET["buscar"] ?? ""));

$resultado = listar_prestamos_articulos($conexion, $estadoElegido, $buscar);

if (!$resultado) {
    mostrar_error("No se pudieron cargar los préstamos.", "inicio.php");
}

$ok    = $_GET["ok"] ?? "";
$token = token_formulario("panol_csrf_token");

$filtrosEstado = [
    "Por retirar" => "Por retirar",
    "Pendiente"   => "Pendientes de devolución",
    "Devuelto"    => "Devueltos",
    "Con daños"   => "Devueltos con daños",
    "Cancelado"   => "Cancelados",
];

$mensajes = [
    "creado"    => "El préstamo se registró correctamente.",
    "retirado"  => "Se registró que el pedido ya fue retirado. Ahora figura como pendiente de devolución.",
    "cancelado" => "El pedido se canceló y las unidades volvieron a estar disponibles.",
    "devuelto"  => "La devolución se registró correctamente.",
];

$titulo = "Préstamos";

include __DIR__ . "/cabecera.php";
?>

<div class="encabezado-pagina">
    <h1>Préstamos y devoluciones</h1>
    <p>Primero aparecen los pedidos por retirar y después los pendientes de devolución.</p>
</div>

<?php if (isset($mensajes[$ok])) { ?>
    <div class="alerta alerta-exito"><?php echo e($mensajes[$ok]); ?></div>
<?php } ?>

<div class="barra-acciones">
    <a class="btn btn-exito" href="crear_prestamo.php">+ Nuevo préstamo</a>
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
            <label for="buscar">Persona o artículo</label>
            <input type="text" id="buscar" name="buscar" placeholder="Nombre de la persona o del artículo"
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
                <th>Artículo</th>
                <th>Cantidad</th>
                <th>Prestado a</th>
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
            <?php
            /* Pedido desde el sitio: se retiró después (o todavía no). Préstamo: se entregó en el momento */
            $esPedido = $fila["fecha_retiro"] === null || $fila["fecha_retiro"] !== $fila["fecha_prestamo"];
            ?>
            <tr>
                <td><?php echo e($fila["id_prestamo"]); ?></td>
                <td>
                    <strong><?php echo e($fila["articulo"]); ?></strong>
                    <?php if (!empty($fila["observaciones"])) { ?>
                        <br><small><?php echo e($fila["observaciones"]); ?></small>
                    <?php } ?>
                </td>
                <td><?php echo e($fila["cantidad"]); ?></td>
                <td><?php echo e($fila["persona"]); ?></td>
                <td>
                    <small>
                        <?php echo $esPedido ? "Pedido" : "Préstamo"; ?>:
                        <?php echo fecha_prestamo($fila["fecha_prestamo"]); ?>
                        <?php if ($esPedido && $fila["fecha_retiro"] !== null) { ?>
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
                    <?php if ($fila["estado"] === "Devuelto" && $fila["condicion_devolucion"] !== null) { ?>
                        <br>
                        <span class="estado <?php echo $fila["condicion_devolucion"] === "Con daños" ? "fuera-servicio" : "operativa"; ?>" style="margin-top:6px;">
                            <?php echo e($fila["condicion_devolucion"]); ?>
                        </span>
                    <?php } ?>
                    <?php if (!empty($fila["detalle_devolucion"])) { ?>
                        <br><small><?php echo nl2br(e($fila["detalle_devolucion"])); ?></small>
                    <?php } ?>
                </td>
                <td><?php echo e($fila["nombre"] . " " . $fila["apellido"]); ?></td>
                <td>
                    <?php if ($fila["estado"] === "Por retirar") { ?>

                        <div class="acciones">
                            <form action="gestionar_pedido.php" method="POST"
                                  onsubmit="return confirm('¿Confirmar que ya se llevó el pedido? Pasará a pendiente de devolución.');">
                                <input type="hidden" name="csrf_token" value="<?php echo e($token); ?>">
                                <input type="hidden" name="id_prestamo" value="<?php echo (int)$fila["id_prestamo"]; ?>">
                                <input type="hidden" name="accion" value="retirado">
                                <button type="submit" class="btn-exito btn-chico">Ya lo retiró</button>
                            </form>

                            <form action="gestionar_pedido.php" method="POST"
                                  onsubmit="return confirm('¿Cancelar este pedido? Las unidades vuelven a quedar disponibles.');">
                                <input type="hidden" name="csrf_token" value="<?php echo e($token); ?>">
                                <input type="hidden" name="id_prestamo" value="<?php echo (int)$fila["id_prestamo"]; ?>">
                                <input type="hidden" name="accion" value="cancelar">
                                <button type="submit" class="btn-peligro btn-chico">Cancelar pedido</button>
                            </form>
                        </div>

                    <?php } elseif ($fila["estado"] === "Pendiente") { ?>

                        <div class="acciones">
                            <a class="btn btn-exito btn-chico"
                               href="devolver_prestamo.php?id=<?php echo (int)$fila["id_prestamo"]; ?>">Registrar devolución</a>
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

<?php include __DIR__ . "/pie.php"; ?>
