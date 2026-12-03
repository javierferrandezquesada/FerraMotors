// Controlador JS de Mi Perfil (panel de Cliente) - FerraMotors

document.addEventListener('DOMContentLoaded', async () => {
    const cliente = await verificarSesion('cliente');
    if (!cliente) return;

    cargarDatosCliente(cliente);

    const btnEditar = document.getElementById('botonEditarPerfil');
    if (btnEditar) {
        btnEditar.addEventListener('click', abrirEditarPerfil);
    }

    const btnCancelarPerfil = document.getElementById('botonCancelarPerfil');
    if (btnCancelarPerfil) {
        btnCancelarPerfil.addEventListener('click', cerrarEditarPerfil);
    }

    const formPerfil = document.getElementById('formularioEditarPerfilCliente');
    if (formPerfil) {
        formPerfil.addEventListener('submit', (event) => {
            event.preventDefault();
            guardarPerfilCliente();
        });
    }
});

// Muestra el formulario de edición precargado con los datos que se ven en pantalla
function abrirEditarPerfil() {
    const dniActual = document.getElementById('clienteDni').textContent;

    document.getElementById('perfil_nombre').value = document.getElementById('clienteNombreCompleto').textContent;
    document.getElementById('perfil_telefono').value = document.getElementById('clienteTelefono').textContent;
    document.getElementById('perfil_dni').value = dniActual === 'No disponible' ? '' : dniActual;

    const seccion = document.getElementById('seccionEditarPerfilCliente');
    seccion.classList.remove('oculto');
    seccion.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function cerrarEditarPerfil() {
    document.getElementById('seccionEditarPerfilCliente').classList.add('oculto');
    document.getElementById('formularioEditarPerfilCliente').reset();
}

// Envía los nuevos datos al backend y repinta el perfil sin recargar la página
async function guardarPerfilCliente() {
    const respuesta = await peticionAPI(URL_AUTH_SW, {
        accion: 'actualizar_perfil',
        nombre: document.getElementById('perfil_nombre').value.trim(),
        telefono: document.getElementById('perfil_telefono').value.trim(),
        dni: document.getElementById('perfil_dni').value.trim()
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        cerrarEditarPerfil();

        // Volver a pedir los datos al servidor para pintar el perfil y la cabecera actualizados
        const cliente = await verificarSesion('cliente');
        if (cliente) {
            cargarDatosCliente(cliente);
        }
    } else {
        alert(respuesta?.msg || 'No se pudieron actualizar tus datos.');
    }
}

// Rellena el bloque superior con los datos del cliente
function cargarDatosCliente(cliente) {
    const iniciales = document.getElementById('clienteIniciales');
    const nombreCompleto = document.getElementById('clienteNombreCompleto');
    const dni = document.getElementById('clienteDni');
    const telefono = document.getElementById('clienteTelefono');
    const email = document.getElementById('clienteEmail');

    if (iniciales && cliente.nombre) {
        const partes = cliente.nombre.trim().split(' ');
        iniciales.textContent = (partes.length > 1
            ? partes[0][0] + partes[1][0]
            : partes[0].substring(0, 2)
        ).toUpperCase();
    }

    if (nombreCompleto) nombreCompleto.textContent = cliente.nombre;
    if (dni) dni.textContent = cliente.dni || 'No disponible';
    if (telefono) telefono.textContent = cliente.telefono || 'No disponible';
    if (email) email.textContent = cliente.email;
}
