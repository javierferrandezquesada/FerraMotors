// Controlador JS del Panel Principal de Cliente - FerraMotors

const URL_VEHICULOS_INICIO = '../../backend/endpoints/vehiculos_sw.php';
const URL_CITAS_INICIO = '../../backend/endpoints/citas_sw.php';

document.addEventListener('DOMContentLoaded', async () => {
    const cliente = await verificarSesion('cliente');

    if (!cliente) {
        return;
    }

    cargarDatosCliente(cliente);
    cargarResumenVehiculos();
    cargarResumenCitas();

    const btnEditar = document.getElementById('botonEditarPerfil');
    if (btnEditar) {
        btnEditar.addEventListener('click', () => {
            alert('La edición de datos personales estará disponible próximamente.');
        });
    }
});

// Rellena el bloque superior con los datos reales del cliente
function cargarDatosCliente(cliente) {
    const iniciales = document.getElementById('clienteIniciales');
    const nombreCompleto = document.getElementById('clienteNombreCompleto');
    const dni = document.getElementById('clienteDni');
    const telefono = document.getElementById('clienteTelefono');
    const email = document.getElementById('clienteEmail');

    if (iniciales && cliente.nombre) {
        const partes = cliente.nombre.trim().split(' ');
        const textoIniciales = partes.length > 1
            ? partes[0][0] + partes[1][0]
            : partes[0].substring(0, 2);
        iniciales.textContent = textoIniciales.toUpperCase();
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

    const vehiculos = respuesta.datos;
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

    const citas = respuesta.datos;
    if (contador) contador.textContent = citas.length;

    if (citas.length === 0) {
        tbody.innerHTML = '<tr><td colspan="5">No tienes citas registradas todavía. Pulsa en "+ Registrar Cita" para solicitar una.</td></tr>';
        return;
    }

    tbody.innerHTML = '';

    citas.forEach((c) => {
        const partes = c.fecha_hora ? c.fecha_hora.split(' ') : [];
        const fechaFormateada = partes.length > 0
            ? `${partes[0].split('-').reverse().join('/')} ${partes[1] ? partes[1].slice(0, 5) : ''}`.trim()
            : '-';

        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>${fechaFormateada}</strong></td>
            <td>${c.vehiculo}</td>
            <td>${c.matricula}</td>
            <td>${c.motivo}</td>
            <td>${obtenerBadgeEstadoInicio(c.estado)}</td>
        `;
        tbody.appendChild(fila);
    });
}

function obtenerBadgeEstadoInicio(estado) {
    switch (estado) {
        case 'pendiente':
            return '<span class="pillEstado estadoPendiente">Pendiente</span>';
        case 'en_proceso':
            return '<span class="pillEstado estadoEnProceso">En Proceso</span>';
        case 'completada':
            return '<span class="pillEstado estadoFinalizada">Completada</span>';
        case 'cancelada':
            return '<span class="pillEstado estadoCancelada">Cancelada</span>';
        default:
            return `<span class="pillEstado">${estado}</span>`;
    }
}