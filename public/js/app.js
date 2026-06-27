function toggleMenu() {
    const sidebar = document.getElementById("sidebar");

    if (sidebar) {
        sidebar.classList.toggle("mostrar");
    }
}

function confirmarAccion(mensaje) {
    return confirm(mensaje);
}

document.addEventListener("DOMContentLoaded", function () {
    const overlay = document.createElement("div");
    overlay.id = "cargandoOverlay";
    overlay.className = "loader-overlay";
    overlay.innerHTML = `
        <div class="loader-card">
            <div class="spinner"></div>
            <p>Procesando...</p>
        </div>
    `;

    document.body.appendChild(overlay);

    const formularios = document.querySelectorAll("form");

    formularios.forEach(function (formulario) {
        formulario.addEventListener("submit", function () {
            overlay.classList.add("mostrar-loader");

            const boton = formulario.querySelector("button[type='submit']");

            if (boton) {
                boton.dataset.textoOriginal = boton.innerText;
                boton.innerText = "Procesando...";
            }
        });
    });
});