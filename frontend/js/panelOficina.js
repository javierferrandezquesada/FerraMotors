// Controlador JS para el Panel de Oficina (Validación y Asignación de Citas) - FerraMotors

const URL_CITAS_OFICINA_SW = '../../backend/endpoints/citas_sw.php';

const FRANJAS_HORARIAS_OFICINA = [
    { inicio: '09:00', fin: '14:00' },
    { inicio: '16:00', fin: '20:00' }
];
const MARGEN_MINUTOS_OFICINA = 30;

let citasCargadas = [];
let mecanicosDisponibles = [];

document.addEventListener('DOMContentLoaded', async () => {
    const usuario = await verificarSesion('oficina');

    if (!usuario) {
        return;
    }

    await cargarMecanicos();
    await cargarCitasOficina();

    const filtroEstado = document.getElementById('filtroEstadoOficina');
    if (filtroEstado) {
        filtroEstado.addEventListener('change', () => {
            cargarCitasOficina();
        });
    }

    const inputFecha = document.getElementById('gestion_fecha');
    if (inputFecha) {
        inputFecha.addEventListener('change', () => {
            const citaId = document.getElementById('cita_id').value;
            actualizarHorasDisponiblesOficina(inputFecha.value, null, citaId);
        });
    }

    const btnCerrarGestion = document.getElementById('botonCerrarGestion');
    if (btnCerrarGestion) {
        btnCerrarGestion.addEventListener('click', cerrarPanelGestion);
    }

    const formGestion = document.getElementById('formularioGestionCita');
    if (formGestion) {
        formGestion.addEventListener('submit', (event) => {
            event.preventDefault();
            guardarGestionCita();
        });
    }
});

// Carga la lista de mecánicos del taller para rellenar el selector
async function cargarMecanicos() {
    const selectMecanico = document.getElementById('gestion_mecanico_id');
    const respuesta = await peticionAPI(URL_CITAS_OFICINA_SW, { accion: 'listar_mecanicos' });

    if (!respuesta || !respuesta.success) {
        selectMecanico.innerHTML = '<option value="">Error al cargar mecánicos</option>';
        return;
    }

    mecanicosDisponibles = respuesta.datos || [];
    selectMecanico.innerHTML = '<option value="">Sin asignar...</option>';

    mecanicosDisponibles.forEach((m) => {
        const opcion = document.createElement('option');
        opcion.value = m.id;
        opcion.textContent = `${m.nombre} — ${m.especialidad}`;
        selectMecanico.appendChild(opcion);
    });
}

// Obtiene todas las citas del taller aplicando el filtro de estado seleccionado
async function cargarCitasOficina() {
    const filtroEstado = document.getElementById('filtroEstadoOficina').value;
    const cuerpoTabla = document.getElementById('cuerpoTablaCitasOficina');

    const payload = { accion: 'listar' };
    if (filtroEstado) {
        payload.estado = filtroEstado;
    }

    const respuesta = await peticionAPI(URL_CITAS_OFICINA_SW, payload);

    if (!respuesta || !respuesta.success) {
        cuerpoTabla.innerHTML = `<tr><td colspan="7">${respuesta?.msg || 'No se pudieron cargar las citas.'}</td></tr>`;
        return;
    }

    citasCargadas = respuesta.datos || [];
    actualizarResumenCitas(citasCargadas);
    renderizarTablaCitasOficina(citasCargadas);
}

// Actualiza los contadores superiores del panel
function actualizarResumenCitas(citas) {
    const pendientes = citas.filter((c) => c.estado === 'pendiente').length;
    const enProceso = citas.filter((c) => c.estado === 'en_proceso').length;
    const completadas = citas.filter((c) => c.estado === 'completada').length;

    document.getElementById('resumenPendientes').textContent = pendientes;
    document.getElementById('resumenEnProceso').textContent = enProceso;
    document.getElementById('resumenCompletadas').textContent = completadas;
    document.getElementById('resumenTotal').textContent = citas.length;
    document.getElementById('contadorCitasOficina').textContent = citas.length;
}

// Pinta las filas en la tabla de oficina
function renderizarTablaCitasOficina(citas) {
    const cuerpoTabla = document.getElementById('cuerpoTablaCitasOficina');

    if (citas.length === 0) {
        cuerpoTabla.innerHTML = '<tr><td colspan="7">No hay solicitudes de cita con el filtro seleccionado.</td></tr>';
        return;
    }

    cuerpoTabla.innerHTML = '';

    citas.forEach((c) => {
        const textoMecanico = c.mecanico_nombre
            ? `<strong>${c.mecanico_nombre}</strong><br><small class="textoSecundarioPanel">${c.mecanico_especialidad}</small>`
            : '<span class="textoSecundarioPanel">Sin asignar</span>';

        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>${formatearFechaHora(c.fecha_hora)}</strong></td>
            <td>${c.cliente_nombre}<br><small class="textoSecundarioPanel">${c.cliente_telefono}</small></td>
            <td>${c.vehiculo}<br><small class="textoSecundarioPanel">${c.matricula}</small></td>
            <td>${c.motivo}</td>
            <td>${textoMecanico}</td>
            <td>${obtenerBadgeEstadoCita(c.estado)}</td>
            <td>
                <button type="button" class="botonSecundario" onclick="abrirGestionCita(${c.id})">Gestionar</button>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });
}

// Abre el bloque superior con los datos de la cita elegida para editarla
async function abrirGestionCita(idCita) {
    const cita = citasCargadas.find((c) => Number(c.id) === Number(idCita));
    if (!cita) return;

    const seccionGestion = document.getElementById('seccionGestionCita');
    document.getElementById('gestionCitaId').textContent = cita.id;
    document.getElementById('cita_id').value = cita.id;
    document.getElementById('gestion_estado').value = cita.estado;
    document.getElementById('gestion_mecanico_id').value = cita.mecanico_id || '';

    document.getElementById('detalleCitaSeleccionada').innerHTML = `
        <div class="itemDetalleCita">
            <span class="etiquetaDetalleCita">Cliente</span>
            <strong>${cita.cliente_nombre} (${cita.cliente_dni})</strong>
        </div>
        <div class="itemDetalleCita">
            <span class="etiquetaDetalleCita">Vehículo</span>
            <strong>${cita.vehiculo} (${cita.matricula})</strong>
        </div>
        <div class="itemDetalleCita">
            <span class="etiquetaDetalleCita">Motivo de la solicitud</span>
            <strong>${cita.motivo}</strong>
        </div>
    `;

    const [fechaActual, horaCompleta] = cita.fecha_hora.split(' ');
    const horaActual = horaCompleta ? horaCompleta.slice(0, 5) : '';

    document.getElementById('gestion_fecha').value = fechaActual;
    await actualizarHorasDisponiblesOficina(fechaActual, horaActual, cita.id);

    seccionGestion.classList.remove('oculto');
    seccionGestion.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// Cierra el formulario de gestión
function cerrarPanelGestion() {
    document.getElementById('seccionGestionCita').classList.add('oculto');
    document.getElementById('formularioGestionCita').reset();
}

// Envía la actualización de estado, mecánico y fecha/hora al backend
async function guardarGestionCita() {
    const idCita = document.getElementById('cita_id').value;
    const estado = document.getElementById('gestion_estado').value;
    const mecanicoId = document.getElementById('gestion_mecanico_id').value;
    const fecha = document.getElementById('gestion_fecha').value;
    const hora = document.getElementById('gestion_hora').value;

    if (!idCita || !estado || !fecha || !hora) {
        alert('Completa el estado, la fecha y la hora definitiva de la cita.');
        return;
    }

    if (estado === 'en_proceso' && !mecanicoId) {
        alert('Debes asignar un mecánico responsable antes de marcar la cita como "En Proceso".');
        return;
    }

    const fechaHoraSql = `${fecha} ${hora}:00`;

    const respuesta = await peticionAPI(URL_CITAS_OFICINA_SW, {
        accion: 'gestionar',
        id: idCita,
        estado: estado,
        mecanico_id: mecanicoId || null,
        fecha_hora: fechaHoraSql
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        cerrarPanelGestion();
        await cargarCitasOficina();
    } else {
        alert(respuesta?.msg || 'No se pudo actualizar la cita.');
    }
}

// Utilidades de tramos horarios de 30 minutos
function horaAMinutos(horaStr) {
    const [horas, minutos] = horaStr.split(':').map(Number);
    return horas * 60 + minutos;
}

function minutosAHora(totalMinutos) {
    const horas = String(Math.floor(totalMinutos / 60)).padStart(2, '0');
    const minutos = String(totalMinutos % 60).padStart(2, '0');
    return `${horas}:${minutos}`;
}

function generarTramosHorarioOficina() {
    const tramos = [];
    FRANJAS_HORARIAS_OFICINA.forEach((franja) => {
        const inicioMin = horaAMinutos(franja.inicio);
        const finMin = horaAMinutos(franja.fin);
        for (let m = inicioMin; m < finMin; m += MARGEN_MINUTOS_OFICINA) {
            tramos.push(minutosAHora(m));
        }
    });
    return tramos;
}

async function actualizarHorasDisponiblesOficina(fecha, horaPreseleccionada = null, excluirId = null) {
    const selectHora = document.getElementById('gestion_hora');
    if (!fecha) {
        selectHora.innerHTML = '<option value="">Selecciona una fecha...</option>';
        return;
    }

    const respuesta = await peticionAPI(URL_CITAS_OFICINA_SW, {
        accion: 'horas_ocupadas',
        fecha: fecha,
        excluir_id: excluirId
    });

    const horasOcupadasMin = (respuesta && respuesta.success ? respuesta.datos : []).map(horaAMinutos);
    const tramos = generarTramosHorarioOficina();

    selectHora.innerHTML = '<option value="">Selecciona una hora...</option>';

    tramos.forEach((tramo) => {
        const minTramo = horaAMinutos(tramo);
        const opcion = document.createElement('option');
        opcion.value = tramo;

        const ocupada = horasOcupadasMin.some(
            (minOcupada) => Math.abs(minTramo - minOcupada) < MARGEN_MINUTOS_OFICINA
        );

        if (ocupada) {
            opcion.disabled = true;
            opcion.textContent = `${tramo} - Ocupada`;
        } else {
            opcion.textContent = tramo;
        }

        if (horaPreseleccionada && tramo === horaPreseleccionada) {
            opcion.selected = true;
        }

        selectHora.appendChild(opcion);
    });
}

function formatearFechaHora(fechaSql) {
    if (!fechaSql) return '-';
    const partes = fechaSql.split(' ');
    const fecha = partes[0].split('-').reverse().join('/');
    const hora = partes[1] ? partes[1].slice(0, 5) : '';
    return `${fecha} ${hora}`.trim();
}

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