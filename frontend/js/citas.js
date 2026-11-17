// Controlador JS para el listado y registro de citas del cliente - FerraMotors

const URL_CITAS_SW = '../../backend/endpoints/citas_sw.php';
const URL_VEHICULOS_CITAS_SW = '../../backend/endpoints/vehiculos_sw.php';

// Horario comercial del taller en intervalos de 30 minutos (hora fin exclusiva)
const FRANJAS_HORARIAS_TALLER = [
    { inicio: '09:00', fin: '14:00' },
    { inicio: '16:00', fin: '20:00' }
];
const MARGEN_MINUTOS_CITA = 30;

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

// Devuelve la fecha local actual en formato YYYY-MM-DD
function obtenerFechaHoyLocal() {
    const ahora = new Date();
    const anio = ahora.getFullYear();
    const mes = String(ahora.getMonth() + 1).padStart(2, '0');
    const dia = String(ahora.getDate()).padStart(2, '0');
    return `${anio}-${mes}-${dia}`;
}

// Evita seleccionar días anteriores al actual en el selector de fecha
function establecerFechaMinima() {
    const inputFecha = document.getElementById('fecha');
    if (!inputFecha) return;

    inputFecha.min = obtenerFechaHoyLocal();
}

// Convierte una cadena 'HH:MM' a minutos totales desde las 00:00
function horaAMinutos(horaStr) {
    const [horas, minutos] = horaStr.split(':').map(Number);
    return horas * 60 + minutos;
}

// Convierte minutos totales desde las 00:00 a formato 'HH:MM'
function minutosAHora(totalMinutos) {
    const horas = String(Math.floor(totalMinutos / 60)).padStart(2, '0');
    const minutos = String(totalMinutos % 60).padStart(2, '0');
    return `${horas}:${minutos}`;
}

// Genera todos los tramos de 30 minutos configurados en FRANJAS_HORARIAS_TALLER
function generarTramosHorario() {
    const tramos = [];

    FRANJAS_HORARIAS_TALLER.forEach((franja) => {
        const inicioMin = horaAMinutos(franja.inicio);
        const finMin = horaAMinutos(franja.fin);

        for (let m = inicioMin; m < finMin; m += MARGEN_MINUTOS_CITA) {
            tramos.push(minutosAHora(m));
        }
    });

    return tramos;
}

// Consulta en BD las citas del día seleccionado y bloquea los tramos sin margen de 30 min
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
            (minOcupada) => Math.abs(minTramo - minOcupada) < MARGEN_MINUTOS_CITA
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
    const fecha = document.getElementById('fecha').value;
    const hora = document.getElementById('hora').value;
    const motivo = document.getElementById('motivo').value.trim();

    if (!vehiculoId || !fecha || !hora || !motivo) {
        alert('Por favor, completa todos los campos de la cita.');
        return;
    }

    // Formatear YYYY-MM-DD + HH:MM a YYYY-MM-DD HH:MM:SS para MySQL
    const fechaHoraSql = `${fecha} ${hora}:00`;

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
        // Refrescamos las horas por si otro usuario reservó ese hueco justo antes
        actualizarHorasDisponibles(fecha);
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