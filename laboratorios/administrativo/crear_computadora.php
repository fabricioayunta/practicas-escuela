<?php
session_start();

if (!isset($_SESSION["id_usuario"]) || (int)($_SESSION["id_rol"] ?? 0) !== 1) {
    header("Location: ../index.php");
    exit();
}

require_once "../conexion/conexion.php";

$labs = mysqli_query($conexion, "SELECT id_laboratorio, nombre FROM laboratorios ORDER BY nombre");
if (!$labs) {
    error_log(mysqli_error($conexion));
    mostrar_error("No se pudieron cargar los laboratorios.");
}

/* Laboratorio que venía elegido en el listado (opcional) */
$idElegido = (int)(filter_input(INPUT_GET, "laboratorio", FILTER_VALIDATE_INT) ?: 0);

$titulo = "Nueva computadora";
$menu   = "admin";

include "../includes/cabecera.php";
?>

<div class="encabezado-pagina">
    <h1>Nueva computadora</h1>
    <p>Se agrega en servicio y con la ficha de componentes vacía, para completarla después.</p>
</div>

<div class="tarjeta">

    <form class="formulario" action="guardar_computadora.php" method="POST">

        <?php echo campo_csrf(); ?>

        <div class="campo">
            <label for="id_laboratorio">Laboratorio</label>
            <select id="id_laboratorio" name="id_laboratorio" required>
                <option value="">Seleccione un laboratorio</option>
                <?php while ($l = mysqli_fetch_assoc($labs)) { ?>
                    <option value="<?php echo e($l["id_laboratorio"]); ?>"
                        <?php echo $idElegido === (int)$l["id_laboratorio"] ? "selected" : ""; ?>>
                        <?php echo e($l["nombre"]); ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div class="campo">
            <label for="numero_pc">Número de computadora</label>
            <input type="text" id="numero_pc" name="numero_pc" inputmode="numeric"
                   pattern="[0-9]{1,2}" maxlength="2" oninput="this.value = this.value.replace(/\D/g, '').slice(0, 2)"
                   required>
            <small>De 1 a 99. No puede repetirse dentro del mismo laboratorio.</small>
        </div>

        <div class="acciones-form">
            <button type="submit" class="btn-exito">Guardar computadora</button>
            <a class="btn btn-secundario" href="computadoras.php<?php echo $idElegido > 0 ? "?laboratorio=" . $idElegido : ""; ?>">Cancelar</a>
        </div>

    </form>

</div>

<?php include "../includes/pie.php"; ?>