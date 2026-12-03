// Controlador JS para el inicio de sesión - FerraMotors

const formularioLogin = document.getElementById("formularioLogin");
const correoElectronico = document.getElementById("correoElectronico");
const contrasena = document.getElementById("contrasena");

// Escuchar el envío del formulario de login
if (formularioLogin) {
    formularioLogin.addEventListener("submit", (event) => {
        event.preventDefault();
        hacerLogin();
    });
}

// Devuelve la vista inicial correspondiente al rol del usuario autenticado
function obtenerRutaPorRol(rol) {
    switch (rol) {
        case 'cliente':
            return 'panelCliente.html';
        case 'oficina':
            return 'panelOficina.html';
        case 'administrador':
            return 'panelAdmin.html';
        case 'mecanico':
            return 'panelMecanico.html';
        default:
            return 'panelCliente.html';
    }
}

// Envía las credenciales al backend y guarda el token si son válidas
function hacerLogin() {
    const datosLogin = {
        accion: "login",
        email: correoElectronico.value,
        contrasena: contrasena.value
    };

    fetch('../../backend/endpoints/auth_sw.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(datosLogin)
    })
    .then(response => response.json())
    .then(resultado => {
        if (resultado.success) {
            // Guardar solo el token; el resto de datos se validan en cada vista con auth.js
            localStorage.setItem('auth_token', resultado.datos.token);
            window.location.href = obtenerRutaPorRol(resultado.datos.rol);
        } else {
            alert(resultado.msg);
        }
    })
    .catch(error => console.error('Error en login:', error));
}