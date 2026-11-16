// Controlador JS para el registro de nuevos clientes - FerraMotors

const formularioRegistro = document.getElementById("formularioRegistro");
const nombreCompleto = document.getElementById("nombreCompleto");
const correoElectronico = document.getElementById("correoElectronico");
const telefono = document.getElementById("telefono");
const dni = document.getElementById("dni");
const contrasena = document.getElementById("contrasena");
const confirmarContrasena = document.getElementById("confirmarContrasena");

// Escuchar el envío del formulario de registro
if (formularioRegistro) {
    formularioRegistro.addEventListener("submit", (event) => {
        event.preventDefault();
        hacerRegistro();
    });
}

// Valida las contraseñas, registra el cliente en el backend y guarda su token
function hacerRegistro() {
    if (contrasena.value !== confirmarContrasena.value) {
        alert("Las contraseñas no coinciden.");
        return;
    }

    const datosRegistro = {
        accion: "registro",
        nombre: nombreCompleto.value,
        email: correoElectronico.value,
        telefono: telefono.value,
        dni: dni.value,
        contrasena: contrasena.value
    };

    fetch('../../backend/endpoints/auth_sw.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(datosRegistro)
    })
    .then(response => response.json())
    .then(resultado => {
        if (resultado.success) {
            // Guardar solo el token de sesión generado tras el registro
            localStorage.setItem('auth_token', resultado.datos.token);
            alert(resultado.msg);
            window.location.href = 'panelCliente.html';
        } else {
            alert(resultado.msg);
        }
    })
    .catch(error => console.error('Error en registro:', error));
}