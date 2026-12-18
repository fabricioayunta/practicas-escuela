<?php
/*
   Pantalla "Registrar devolución" de un insumo (administrativo y EMATP).
   La página que la incluye ya verificó la sesión y el rol, y definió $menu.

   GET  -> muestra el préstamo y pregunta cómo volvió el insumo
   POST -> guarda la devolución (en condiciones o con daños + qué pasó)
*/
require_once __DIR__ . "/funciones_pi.php";

$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!token_valido("pi_csrf_token")) {
        mostrar_error("El formulario venció o no es válido. Vuelva a abrir la devolución.", "prestamos.php");
    }

    $id        = filter_var($_POST["id_prestamo"] ?? "", FILTER_VALIDATE_INT);
    $condicion = (string)($_POST["condicion"] ?? "");
    $detalle   = trim((string)($_POST["detalle"] ?? ""));

    if ($id === false || $id <= 0) {
        mostrar_error("Préstamo inválido.", "prestamos.php");
    }

    $error = devolver_prestamo_insumo($conexion, $id, $condicion, $detalle);

    if ($error !== "") {
        mostrar_error($error);
    }

    header("Location: prestamos.php?ok=devuelto");
    exit();
}

if ($id === false || $id === null || $id <= 0) {
    mostrar_error("Préstamo inválido.", "prestamos.php");
}

$prestamo = prestamo_insumo($conexion, $id);

if (!$prestamo) {
    mostrar_error("No se encontró el préstamo.", "prestamos.php");
}

if ($prestamo["estado"] === "Por retirar") {
    mostrar_error("Este pedido todavía no se retiró. Primero márquelo como retirado.", "prestamos.php");
}

if ($prestamo["estado"] !== "Pendiente") {
    mostrar_error("Este préstamo no está pendiente de devolución.", "prestamos.php");
}

$titulo = "Registrar devolución";

include __DIR__ . "/cabecera.php";
?>

<div class="encabezado-pagina">
    <h1>Registrar devolución</h1>
    <p>Revise el insumo antes de recibirlo.</p>
</div>

<div class="tarjeta">

    <div class="tabla-responsive" style="box-shadow:none;">
        <table class="ficha">
            <tr><td>Préstamo</td><td>N.º <?php echo e($prestamo["id_prestamo"]); ?></td></tr>
            <tr><td>Insumo</td><td><strong><?php echo e($prestamo["insumo"]); ?></strong></td></tr>
            <tr><td>Cantidad</td><td><?php echo e($prestamo["cantidad"]); ?></td></tr>
            <tr><td>Entregado a</td><td><?php echo e($prestamo["persona"]); ?></td></tr>
            <tr><td>Se lo llevó</td><td><?php echo fecha_prestamo($prestamo["fecha_entrega"]); ?></td></tr>
            <?php if (!empty($prestamo["fecha_devolucion_estimada"])) { ?>
                <tr><td>Devolver antes de</td><td><?php echo celda_fecha_estimada($prestamo); ?></td></tr>
            <?php } ?>
            <?php if (!empty($prestamo["observaciones"])) { ?>
                <tr><td>Observaciones</td><td><?php echo nl2br(e($prestamo["observaciones"])); ?></td></tr>
            <?php } ?>
        </table>
    </div>

    <form class="formulario" action="devolver_prestamo.php" method="POST" style="margin-top:18px;">

        <input type="hidden" name="csrf_token" value="<?php echo e(token_formulario("pi_csrf_token")); ?>">
        <input type="hidden" name="id_prestamo" value="<?php echo (int)$prestamo["id_prestamo"]; ?>">

        <fieldset>
            <legend>¿Cómo volvió el insumo?</legend>
            <div class="opciones" style="margin-bottom:14px;">
                <label class="opcion">
                    <input type="radio" name="condicion" value="En condiciones" required checked>
                    En condiciones
                </label>
                <label class="opcion">
                    <input type="radio" name="condicion" value="Con daños" required>
                    Algo vino roto o dañado
                </label>
            </div>
        </fieldset>

        <div class="campo">
            <label for="detalle">Qué vino roto o dañado</label>
            <textarea id="detalle" name="detalle" rows="4" maxlength="500"
                      placeholder="Por ejemplo: la boquilla vino tapada y el carrete de filamento está partido."></textarea>
            <small>Opcional si volvió en condiciones. Obligatorio si algo vino roto.</small>
        </div>

        <div class="acciones-form">
            <button type="submit" class="btn-exito">Registrar devolución</button>
            <a class="btn btn-secundario" href="prestamos.php">Cancelar</a>
        </div>

    </form>

</div>

<script>
    /* Si algo vino roto, la descripción pasa a ser obligatoria */
    (function () {
        var detalle = document.getElementById("detalle");
        var radios  = document.querySelectorAll('input[name="condicion"]');

        function actualizar() {
            detalle.required = document.querySelector('input[name="condicion"]:checked').value === "Con daños";
        }

        radios.forEach(function (radio) {
            radio.addEventListener("change", actualizar);
        });

        actualizar();
    })();
</script>

<?php include __DIR__ . "/pie.php"; ?>
