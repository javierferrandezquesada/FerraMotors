// Controlador JS para el listado y registro de citas del cliente - FerraMotors

const URL_CITAS_SW = '../../backend/endpoints/citas_sw.php';
const URL_VEHICULOS_CITAS_SW = '../../backend/endpoints/vehiculos_sw.php';

const cuerpoTablaCitas = document.getElementById('cuerpoTablaCitas');
const contadorCitas = document.getElementById('contadorCitas');
const formularioCita = document.getElementById('formularioCita');

document.addEventListener('DOMContentLoaded', async () => {
    const cliente = await verificarSesion('cliente');

    if (!cliente) {
        return;
    }

    // Si estamos en citas.html, cargar la tabla de citas
    if (cuerpoTablaCitas) {
        cargarCitas();
    }

    // Si estamos en registroCita.html, cargar los vehículos del cliente y configurar el formulario
    if (formularioCita) {
        establecerFechaMinima();
        cargarVehiculosSelector();

        formularioCita.addEventListener('submit', (event) => {
            event.preventDefault();
            registrarCita();
        });
    }
});

// Evita seleccionar fechas anteriores al momento actual en el selector
function establecerFechaMinima() {
    const inputFecha = document.getElementById('fecha_hora');
    if (!inputFecha) return;

    const ahora = new Date();
    ahora.setMinutes(ahora.getMinutes() - ahora.getTimezoneOffset());
    inputFecha.min = ahora.toISOString().slice(0, 16);
}

// Solicita al backend las citas del cliente autenticado
async function cargarCitas() {
    const respuesta = await peticionAPI(URL_CITAS_SW, { accion: 'listar' });

    if (!respuesta || !respuesta.success) {
        cuerpoTablaCitas.innerHTML = `<tr><td colspan="6">${respuesta?.msg || 'No se pudieron cargar las citas.'}</td></tr>`;
        return;
    }

    renderizarTablaCitas(respuesta.datos);
}

// Dibuja las filas de citas dentro de la tabla HTML
function renderizarTablaCitas(citas) {
    if (contadorCitas) {
        contadorCitas.textContent = citas.length;
    }

    if (citas.length === 0) {
        cuerpoTablaCitas.innerHTML = '<tr><td colspan="6">Aún no tienes citas registradas. Pulsa en "+ Registrar Cita" para solicitar la primera.</td></tr>';
        return;
    }

    cuerpoTablaCitas.innerHTML = '';

    citas.forEach((c) => {
        const botonAccion = c.estado === 'pendiente'
            ? `<button type="button" class="botonSecundario" onclick="cancelarCita(${c.id})">Cancelar</button>`
            : '<span class="textoSecundarioPanel">-</span>';

        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>${formatearFechaHora(c.fecha_hora)}</strong></td>
            <td>${c.vehiculo}</td>
            <td>${c.matricula}</td>
            <td>${c.motivo}</td>
            <td>${obtenerBadgeEstadoCita(c.estado)}</td>
            <td>${botonAccion}</td>
        `;
        cuerpoTablaCitas.appendChild(fila);
    });
}

// Rellena el desplegable de vehículos en registroCita.html
async function cargarVehiculosSelector() {
    const selectVehiculo = document.getElementById('vehiculo_id');
    const botonGuardar = document.getElementById('botonGuardarCita');

    const respuesta = await peticionAPI(URL_VEHICULOS_CITAS_SW, { accion: 'listar' });

    if (!respuesta || !respuesta.success) {
        selectVehiculo.innerHTML = '<option value="">Error al cargar tus vehículos</option>';
        if (botonGuardar) botonGuardar.disabled = true;
        return;
    }

    const vehiculos = respuesta.datos;

    if (vehiculos.length === 0) {
        selectVehiculo.innerHTML = '<option value="">No tienes vehículos registrados (añade uno primero)</option>';
        if (botonGuardar) botonGuardar.disabled = true;
        return;
    }

    selectVehiculo.innerHTML = '<option value="">Selecciona un vehículo...</option>';

    vehiculos.forEach((v) => {
        const opcion = document.createElement('option');
        opcion.value = v.id;
        opcion.textContent = `${v.marca} ${v.modelo} (${v.matricula})`;
        selectVehiculo.appendChild(opcion);
    });
}

// Envía la nueva cita al backend y redirige al listado
async function registrarCita() {
    const vehiculoId = document.getElementById('vehiculo_id').value;
    const fechaHoraRaw = document.getElementById('fecha_hora').value;
    const motivo = document.getElementById('motivo').value.trim();

    if (!vehiculoId || !fechaHoraRaw || !motivo) {
        alert('Por favor, completa todos los campos de la cita.');
        return;
    }

    // Formatear YYYY-MM-DDTHH:MM a YYYY-MM-DD HH:MM:SS para MySQL
    const fechaHoraSql = fechaHoraRaw.replace('T', ' ') + ':00';

    const respuesta = await peticionAPI(URL_CITAS_SW, {
        accion: 'registrar',
        vehiculo_id: vehiculoId,
        fecha_hora: fechaHoraSql,
        motivo: motivo
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        window.location.href = 'citas.html';
    } else {
        alert(respuesta?.msg || 'No se pudo registrar la cita.');
    }
}

// Cancela una cita pendiente previa confirmación
async function cancelarCita(idCita) {
    if (!confirm('¿Seguro que deseas cancelar esta cita?')) {
        return;
    }

    const respuesta = await peticionAPI(URL_CITAS_SW, {
        accion: 'cancelar',
        id: idCita
    });

    if (respuesta && respuesta.success) {
        cargarCitas();
    } else {
        alert(respuesta?.msg || 'No se pudo cancelar la cita.');
    }
}

// Formatea fecha SQL (YYYY-MM-DD HH:MM:SS) a DD/MM/YYYY HH:MM
function formatearFechaHora(fechaSql) {
    if (!fechaSql) return '-';
    const partes = fechaSql.split(' ');
    const fecha = partes[0].split('-').reverse().join('/');
    const hora = partes[1] ? partes[1].slice(0, 5) : '';
    return `${fecha} ${hora}`.trim();
}

// Devuelve la etiqueta visual correspondiente al estado de la cita
function obtenerBadgeEstadoCita(estado) {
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