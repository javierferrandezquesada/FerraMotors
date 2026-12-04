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

// peticionAPI = "petición a la API": el fetch común de todo el proyecto, para no repetirlo en cada archivo.
// Recibe la URL del servicio web (_sw.php) y los datos a enviar (con la accion), les añade el token
// del localStorage, hace el fetch y devuelve la respuesta del PHP (su $arraySalida) ya convertida en objeto.
// Si el servidor dice que la sesión no vale (logged: false), manda al login.
async function peticionAPI(urlEndpoint, datosEnvio = {}, requiereToken = true) {
    const token = obtenerToken();

    if (requiereToken && !token) {
        expulsarALogin();
        return { logged: false, success: false, msg: 'No hay token activo.' };
    }

    const cuerpoPeticion = token ? { ...datosEnvio, token: token } : datosEnvio;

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
// rolRequerido puede ser un texto ('cliente') o una lista de roles (['oficina', 'administrador'])
async function verificarSesion(rolRequerido = null) {
    const data = await peticionAPI(URL_AUTH_SW, { accion: 'verificarToken' });

    if (!data || !data.logged || !data.datos) {
        expulsarALogin();
        return null;
    }

    const rolesPermitidos = Array.isArray(rolRequerido) ? rolRequerido : [rolRequerido];
    if (rolRequerido && !rolesPermitidos.includes(data.datos.rol)) {
        expulsarALogin();
        return null;
    }

    const spanNombre = document.getElementById('usuarioNombre');
    if (spanNombre) {
        spanNombre.textContent = data.datos.nombre;
    }

    // El administrador reutiliza las vistas de oficina: se adapta la cabecera
    const paginasOficina = ['panelOficina.html', 'gestionarCita.html', 'vehiculosOficina.html', 'facturasOficina.html', 'emitirFactura.html'];
    const paginaActual = window.location.pathname.split('/').pop();
    if (data.datos.rol === 'administrador' && paginasOficina.includes(paginaActual)) {
        adaptarCabeceraAdministrador();
    }

    const btnSalir = document.getElementById('botonCerrarSesion');
    if (btnSalir && !btnSalir.dataset.listenerAsignado) {
        btnSalir.dataset.listenerAsignado = 'true';
        btnSalir.addEventListener('click', cerrarSesion);
    }

    return data.datos;
}

// Cambia la pastilla y el rol de la cabecera y añade el enlace "Usuarios" al menú
function adaptarCabeceraAdministrador() {
    const pastilla = document.querySelector('.marcaCabecera .pillEstado');
    if (pastilla) {
        pastilla.textContent = 'Panel Administrador';
    }

    const spanRol = document.querySelector('.badgeUsuario .rolUsuario');
    if (spanRol) {
        spanRol.textContent = 'Administrador';
    }

    const nav = document.querySelector('.navegacionPanel');
    if (nav && !nav.querySelector('a[href="panelAdmin.html"]')) {
        nav.insertAdjacentHTML('afterbegin', '<a href="panelAdmin.html" class="itemNavegacion">Usuarios</a>');
    }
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