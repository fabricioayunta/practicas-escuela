<?php
/*
   Botón "Mostrar / Ocultar" en cada campo de contraseña.
   Lo incluye el pie de los tres módulos, así aparece en todos los
   inicios de sesión y en los formularios para crear o editar usuarios.
   Sin JavaScript el campo sigue funcionando como siempre (oculto).
*/
?>
<script>
document.querySelectorAll('input[type="password"]').forEach(function (campo) {
    var envoltura = document.createElement("div");
    envoltura.className = "campo-contrasena";
    campo.parentNode.insertBefore(envoltura, campo);
    envoltura.appendChild(campo);

    var boton = document.createElement("button");
    boton.type = "button";
    boton.className = "btn-ver-contrasena";
    boton.setAttribute("aria-controls", campo.id);
    envoltura.appendChild(boton);

    function mostrar(visible) {
        campo.type = visible ? "text" : "password";
        boton.textContent = visible ? "Ocultar" : "Mostrar";
        boton.setAttribute("aria-pressed", visible ? "true" : "false");
        boton.setAttribute("aria-label", visible ? "Ocultar la contraseña" : "Mostrar la contraseña");
    }

    boton.addEventListener("click", function () {
        mostrar(campo.type === "password");
        campo.focus();
    });

    /* Al enviar, se vuelve a ocultar (así el navegador no la guarda como texto común) */
    if (campo.form) {
        campo.form.addEventListener("submit", function () {
            mostrar(false);
        });
    }

    mostrar(false);
});
</script>
