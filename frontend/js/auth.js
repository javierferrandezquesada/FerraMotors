// Módulo genérico de autenticación y peticiones AJAX - FerraMotors

const URL_AUTH_SW = '../../backend/endpoints/auth_sw.php';

// Recupera el token de sesión guardado en localStorage
function obtenerToken() {
    return localStorage.getItem('auth_token');
}

// Borra el token y redirige al login
function expulsarALogin() {
    localStorage.removeItem('auth_token');
    window.location.href = 'login.html';
}

// Wrapper genérico para peticiones POST JSON enviando el token cuando la ruta es privada
async function peticionAPI(urlEndpoint, payload = {}, requiereToken = true) {
    const token = obtenerToken();

    if (requiereToken && !token) {
        expulsarALogin();
        return { logged: false, success: false, msg: 'No hay token activo.' };
    }

    const cuerpoPeticion = token ? { ...payload, token: token } : payload;

    const respuesta = await fetch(urlEndpoint, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(cuerpoPeticion)
    });

    const data = await respuesta.json();

    // Si el backend indica que la sesión no es válida en una ruta privada, redirigir al login
    if (requiereToken && data.logged === false) {
        expulsarALogin();
    }

    return data;
}

// Comprueba el token al cargar una vista privada y pinta datos comunes de cabecera
async function verificarSesion(rolRequerido = null) {
    const data = await peticionAPI(URL_AUTH_SW, { accion: 'verificarToken' });

    if (!data || !data.logged || !data.datos) {
        expulsarALogin();
        return null;
    }

    if (rolRequerido && data.datos.rol !== rolRequerido) {
        expulsarALogin();
        return null;
    }

    const spanNombre = document.getElementById('usuarioNombre');
    if (spanNombre) {
        spanNombre.textContent = data.datos.nombre;
    }

    const btnSalir = document.getElementById('botonCerrarSesion');
    if (btnSalir && !btnSalir.dataset.listenerAsignado) {
        btnSalir.dataset.listenerAsignado = 'true';
        btnSalir.addEventListener('click', cerrarSesion);
    }

    return data.datos;
}

// Cierra sesión en el backend y limpia el navegador
async function cerrarSesion() {
    const token = obtenerToken();

    if (token) {
        try {
            await fetch(URL_AUTH_SW, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ accion: 'logout', token: token })
            });
        } catch (error) {
            console.error('Error al cerrar sesión en el servidor:', error);
        }
    }

    expulsarALogin();
}