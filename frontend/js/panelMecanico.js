// Controlador JS para el Panel de Mecánico (Hoja de Trabajo) - FerraMotors

const URL_CITAS_MECANICO_SW = '../../backend/endpoints/citas_sw.php';

let intervencionesAsignadas = [];

document.addEventListener('DOMContentLoaded', async () => {
    const mecanico = await verificarSesion('mecanico');

    if (!mecanico) {
        return;
    }

    const spanEspecialidad = document.getElementById('especialidadMecanico');
    if (spanEspecialidad && mecanico.especialidad) {
        spanEspecialidad.textContent = `Mecánico · ${mecanico.especialidad}`;
    }

    await cargarHojaTrabajo();

    const filtroEstado = document.getElementById('filtroEstadoMecanico');
    if (filtroEstado) {
        filtroEstado.addEventListener('change', () => {
            cargarHojaTrabajo();
        });
    }

    const btnCerrarDetalle = document.getElementById('botonCerrarDetalle');
    if (btnCerrarDetalle) {
        btnCerrarDetalle.addEventListener('click', cerrarFichaIntervencion);
    }

    const formEstado = document.getElementById('formularioEstadoMecanico');
    if (formEstado) {
        formEstado.addEventListener('submit', (event) => {
            event.preventDefault();
            guardarEstadoIntervencion();
        });
    }
});

// Solicita al backend únicamente las citas asignadas al mecánico autenticado
async function cargarHojaTrabajo() {
    const filtroEstado = document.getElementById('filtroEstadoMecanico').value;
    const cuerpoTabla = document.getElementById('cuerpoTablaMecanico');

    const payload = { accion: 'listar' };
    if (filtroEstado) {
        payload.estado = filtroEstado;
    }

    const respuesta = await peticionAPI(URL_CITAS_MECANICO_SW, payload);

    if (!respuesta || !respuesta.success) {
        cuerpoTabla.innerHTML = `<tr><td colspan="8">${respuesta?.msg || 'No se pudo cargar tu hoja de trabajo.'}</td></tr>`;
        return;
    }

    intervencionesAsignadas = respuesta.datos || [];
    actualizarResumenMecanico(intervencionesAsignadas);
    renderizarTablaMecanico(intervencionesAsignadas);
}

// Calcula los indicadores superiores del mecánico
function actualizarResumenMecanico(lista) {
    const enProceso = lista.filter((c) => c.estado === 'en_proceso').length;
    const completadas = lista.filter((c) => c.estado === 'completada').length;
    const horasTotales = lista.reduce((acum, c) => acum + parseFloat(c.horas_trabajo || 0), 0);

    document.getElementById('resumenMecanicoProceso').textContent = enProceso;
    document.getElementById('resumenMecanicoCompletadas').textContent = completadas;
    document.getElementById('resumenMecanicoHoras').textContent = `${horasTotales.toFixed(2)} h`;
    document.getElementById('resumenMecanicoTotal').textContent = lista.length;
    document.getElementById('contadorIntervenciones').textContent = lista.length;
}

// Pinta las filas en la tabla de hoja de trabajo
function renderizarTablaMecanico(lista) {
    const cuerpoTabla = document.getElementById('cuerpoTablaMecanico');

    if (lista.length === 0) {
        cuerpoTabla.innerHTML = '<tr><td colspan="8">No tienes intervenciones asignadas con el filtro actual.</td></tr>';
        return;
    }

    cuerpoTabla.innerHTML = '';

    lista.forEach((c) => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>${formatearFechaHora(c.fecha_hora)}</strong></td>
            <td>${c.vehiculo}<br><small class="textoSecundarioPanel">${c.vehiculo_tipo} (${c.vehiculo_anio})</small></td>
            <td><strong>${c.matricula}</strong></td>
            <td>${c.cliente_nombre}<br><small class="textoSecundarioPanel">${c.cliente_telefono}</small></td>
            <td>${c.motivo}</td>
            <td>${parseFloat(c.horas_trabajo || 0).toFixed(2)} h</td>
            <td>${obtenerBadgeEstadoCita(c.estado)}</td>
            <td>
                <button type="button" class="botonSecundario" onclick="abrirFichaIntervencion(${c.id})">Ver Ficha</button>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });
}

// Muestra los detalles completos de la avería y el vehículo seleccionado
function abrirFichaIntervencion(idCita) {
    const cita = intervencionesAsignadas.find((c) => Number(c.id) === Number(idCita));
    if (!cita) return;

    const seccionDetalle = document.getElementById('seccionDetalleIntervencion');
    document.getElementById('detalleOrdenId').textContent = cita.id;
    document.getElementById('intervencion_id').value = cita.id;

    const selectEstado = document.getElementById('mecanico_estado');
    selectEstado.value = (cita.estado === 'completada') ? 'completada' : 'en_proceso';

    document.getElementById('gridFichaVehiculoAveria').innerHTML = `
        <div class="itemDetalleCita">
            <span class="etiquetaDetalleCita">Vehículo</span>
            <strong>${cita.vehiculo} (${cita.matricula})</strong>
        </div>
        <div class="itemDetalleCita">
            <span class="etiquetaDetalleCita">Tipo y Año</span>
            <strong>${cita.vehiculo_tipo} · Año ${cita.vehiculo_anio}</strong>
        </div>
        <div class="itemDetalleCita">
            <span class="etiquetaDetalleCita">Fecha y Hora Programada</span>
            <strong>${formatearFechaHora(cita.fecha_hora)}</strong>
        </div>
        <div class="itemDetalleCita">
            <span class="etiquetaDetalleCita">Cliente y Contacto</span>
            <strong>${cita.cliente_nombre} · ${cita.cliente_telefono}</strong>
        </div>
        <div class="itemDetalleCita">
            <span class="etiquetaDetalleCita">Horas Imputadas</span>
            <strong>${parseFloat(cita.horas_trabajo || 0).toFixed(2)} horas</strong>
        </div>
        <div class="itemDetalleCita">
            <span class="etiquetaDetalleCita">Estado Actual</span>
            <strong>${cita.estado.replace('_', ' ').toUpperCase()}</strong>
        </div>
        <div class="itemDetalleCita anchoCompleto">
            <span class="etiquetaDetalleCita">Descripción de la Avería / Motivo de Entrada</span>
            <strong>${cita.motivo}</strong>
        </div>
    `;

    seccionDetalle.classList.remove('oculto');
    seccionDetalle.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// Oculta la ficha de detalle
function cerrarFichaIntervencion() {
    document.getElementById('seccionDetalleIntervencion').classList.add('oculto');
    document.getElementById('formularioEstadoMecanico').reset();
}

// Envía el cambio de estado de la reparación al servidor
async function guardarEstadoIntervencion() {
    const idCita = document.getElementById('intervencion_id').value;
    const estado = document.getElementById('mecanico_estado').value;

    if (!idCita || !estado) {
        return;
    }

    const respuesta = await peticionAPI(URL_CITAS_MECANICO_SW, {
        accion: 'actualizar_estado_mecanico',
        id: idCita,
        estado: estado
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        cerrarFichaIntervencion();
        await cargarHojaTrabajo();
    } else {
        alert(respuesta?.msg || 'No se pudo actualizar el estado de la reparación.');
    }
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