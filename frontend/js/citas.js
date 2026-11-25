// Controlador JS para el listado y registro de citas del cliente - FerraMotors

const URL_CITAS_SW = '../../backend/endpoints/citas_sw.php';
const URL_VEHICULOS_CITAS_SW = '../../backend/endpoints/vehiculos_sw.php';

const cuerpoTablaCitas = document.getElementById('cuerpoTablaCitas');
const contadorCitas = document.getElementById('contadorCitas');
const formularioCita = document.getElementById('formularioCita');

document.addEventListener('DOMContentLoaded', async () => {
    const cliente = await verificarSesion('cliente');
    if (!cliente) return;

    if (cuerpoTablaCitas) {
        cargarCitas();
    }

    if (formularioCita) {
        establecerFechaMinima();
        cargarVehiculosSelector();

        const inputFecha = document.getElementById('fecha');
        if (inputFecha) {
            inputFecha.addEventListener('change', () => {
                actualizarHorasDisponibles(inputFecha.value);
            });
        }

        formularioCita.addEventListener('submit', (event) => {
            event.preventDefault();
            registrarCita();
        });
    }
});

// Devuelve la fecha local en formato YYYY-MM-DD
function obtenerFechaHoyLocal() {
    const ahora = new Date();
    const anio = ahora.getFullYear();
    const mes = String(ahora.getMonth() + 1).padStart(2, '0');
    const dia = String(ahora.getDate()).padStart(2, '0');
    return `${anio}-${mes}-${dia}`;
}

function establecerFechaMinima() {
    const inputFecha = document.getElementById('fecha');
    if (inputFecha) {
        inputFecha.min = obtenerFechaHoyLocal();
    }
}

// Consulta horas ocupadas y marca los tramos disponibles para la fecha elegida
async function actualizarHorasDisponibles(fecha) {
    const selectHora = document.getElementById('hora');
    if (!selectHora) return;

    if (!fecha) {
        selectHora.innerHTML = '<option value="">Selecciona primero una fecha...</option>';
        selectHora.disabled = true;
        return;
    }

    selectHora.disabled = true;
    selectHora.innerHTML = '<option value="">Consultando disponibilidad...</option>';

    const respuesta = await peticionAPI(URL_CITAS_SW, {
        accion: 'horas_ocupadas',
        fecha: fecha
    });

    if (!respuesta || !respuesta.success) {
        selectHora.innerHTML = '<option value="">Error al consultar horas disponibles</option>';
        return;
    }

    const horasOcupadasMin = (respuesta.datos || []).map(horaAMinutos);
    const tramos = generarTramosHorario();

    const esHoy = fecha === obtenerFechaHoyLocal();
    const ahora = new Date();
    const minutosActuales = ahora.getHours() * 60 + ahora.getMinutes();

    selectHora.innerHTML = '<option value="">Selecciona una hora...</option>';
    let hayHuecosLibres = false;

    tramos.forEach((tramo) => {
        const minTramo = horaAMinutos(tramo);
        const opcion = document.createElement('option');
        opcion.value = tramo;

        const ocupada = horasOcupadasMin.some(
            (minOcupada) => Math.abs(minTramo - minOcupada) < MARGEN_MINUTOS_TALLER
        );
        const pasada = esHoy && minTramo <= minutosActuales;

        if (ocupada) {
            opcion.disabled = true;
            opcion.textContent = `${tramo} - Ocupada`;
        } else if (pasada) {
            opcion.disabled = true;
            opcion.textContent = `${tramo} - No disponible`;
        } else {
            opcion.textContent = tramo;
            hayHuecosLibres = true;
        }

        selectHora.appendChild(opcion);
    });

    if (!hayHuecosLibres) {
        selectHora.innerHTML = '<option value="">No quedan horas disponibles para este día</option>';
        selectHora.disabled = true;
    } else {
        selectHora.disabled = false;
    }
}

async function cargarCitas() {
    const respuesta = await peticionAPI(URL_CITAS_SW, { accion: 'listar' });
    if (!respuesta || !respuesta.success) {
        cuerpoTablaCitas.innerHTML = `<tr><td colspan="6">${respuesta?.msg || 'No se pudieron cargar las citas.'}</td></tr>`;
        return;
    }

    renderizarTablaCitas(respuesta.datos || []);
}

function renderizarTablaCitas(citas) {
    if (contadorCitas) contadorCitas.textContent = citas.length;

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
            <td>${badgeEstadoCita(c.estado)}</td>
            <td>${botonAccion}</td>
        `;
        cuerpoTablaCitas.appendChild(fila);
    });
}

async function cargarVehiculosSelector() {
    const selectVehiculo = document.getElementById('vehiculo_id');
    const botonGuardar = document.getElementById('botonGuardarCita');

    const respuesta = await peticionAPI(URL_VEHICULOS_CITAS_SW, { accion: 'listar' });
    if (!respuesta || !respuesta.success) {
        selectVehiculo.innerHTML = '<option value="">Error al cargar tus vehículos</option>';
        if (botonGuardar) botonGuardar.disabled = true;
        return;
    }

    const vehiculos = respuesta.datos || [];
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

async function registrarCita() {
    const vehiculoId = document.getElementById('vehiculo_id').value;
    const fecha = document.getElementById('fecha').value;
    const hora = document.getElementById('hora').value;
    const motivo = document.getElementById('motivo').value.trim();

    if (!vehiculoId || !fecha || !hora || !motivo) {
        alert('Por favor, completa todos los campos de la cita.');
        return;
    }

    const respuesta = await peticionAPI(URL_CITAS_SW, {
        accion: 'registrar',
        vehiculo_id: vehiculoId,
        fecha_hora: `${fecha} ${hora}:00`,
        motivo: motivo
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        window.location.href = 'citas.html';
    } else {
        alert(respuesta?.msg || 'No se pudo registrar la cita.');
        actualizarHorasDisponibles(fecha);
    }
}

async function cancelarCita(idCita) {
    if (!confirm('¿Seguro que deseas cancelar esta cita?')) return;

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