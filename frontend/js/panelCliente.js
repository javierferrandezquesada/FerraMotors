// Controlador JS del Panel Principal de Cliente - FerraMotors

const URL_VEHICULOS_INICIO = '../../backend/endpoints/vehiculos_sw.php';
const URL_CITAS_INICIO = '../../backend/endpoints/citas_sw.php';

document.addEventListener('DOMContentLoaded', async () => {
    const cliente = await verificarSesion('cliente');
    if (!cliente) return;

    cargarDatosCliente(cliente);
    cargarResumenVehiculos();
    cargarResumenCitas();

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

// Carga los vehículos del cliente en la tabla resumen de inicio
async function cargarResumenVehiculos() {
    const tbody = document.getElementById('tablaVehiculosInicio');
    const contador = document.getElementById('contadorVehiculosInicio');

    const respuesta = await peticionAPI(URL_VEHICULOS_INICIO, { accion: 'listar' });
    if (!respuesta || !respuesta.success) {
        tbody.innerHTML = `<tr><td colspan="5">${respuesta?.msg || 'No se pudieron cargar los vehículos.'}</td></tr>`;
        return;
    }

    const vehiculos = respuesta.datos || [];
    if (contador) contador.textContent = vehiculos.length;

    if (vehiculos.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5">No tienes vehículos registrados todavía. Pulsa en "+ Registrar Vehículo" para añadir uno.</td></tr>';
        return;
    }

    tbody.innerHTML = '';
    vehiculos.forEach((v) => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>${v.matricula}</strong></td>
            <td>${v.marca}</td>
            <td>${v.modelo}</td>
            <td>${v.anio}</td>
            <td><span class="badgeTipo">${v.tipo}</span></td>
        `;
        tbody.appendChild(fila);
    });
}

// Carga las citas del cliente en la tabla resumen de inicio
async function cargarResumenCitas() {
    const tbody = document.getElementById('tablaCitasInicio');
    const contador = document.getElementById('contadorCitasInicio');
    if (!tbody) return;

    const respuesta = await peticionAPI(URL_CITAS_INICIO, { accion: 'listar' });
    if (!respuesta || !respuesta.success) {
        tbody.innerHTML = `<tr><td colspan="5">${respuesta?.msg || 'No se pudieron cargar las citas.'}</td></tr>`;
        return;
    }

    const citas = respuesta.datos || [];
    if (contador) contador.textContent = citas.length;

    if (citas.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5">No tienes citas registradas todavía. Pulsa en "+ Registrar Cita" para solicitar una.</td></tr>';
        return;
    }

    tbody.innerHTML = '';
    citas.forEach((c) => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>${formatearFechaHora(c.fecha_hora)}</strong></td>
            <td>${c.vehiculo}</td>
            <td>${c.matricula}</td>
            <td>${c.motivo}</td>
            <td>${badgeEstadoCita(c.estado)}</td>
        `;
        tbody.appendChild(fila);
    });
}