// Controlador JS de la pantalla Gestionar Cita (Oficina) - FerraMotors

const URL_CITAS_GESTION_SW = '../../backend/endpoints/citas_sw.php';

document.addEventListener('DOMContentLoaded', async () => {
    const usuario = await verificarSesion(['oficina', 'administrador']);
    if (!usuario) return;

    // El ID de la cita llega en la URL: gestionarCita.html?id=12
    const idCita = new URLSearchParams(window.location.search).get('id');
    if (!idCita) {
        window.location.href = 'panelOficina.html';
        return;
    }

    await cargarMecanicos();
    await cargarCita(idCita);

    const inputFecha = document.getElementById('gestion_fecha');
    if (inputFecha) {
        inputFecha.addEventListener('change', () => {
            actualizarHorasDisponiblesOficina(inputFecha.value, null, idCita);
        });
    }

    const formGestion = document.getElementById('formularioGestionCita');
    if (formGestion) {
        formGestion.addEventListener('submit', (event) => {
            event.preventDefault();
            guardarGestionCita();
        });
    }
});

async function cargarMecanicos() {
    const selectMecanico = document.getElementById('gestion_mecanico_id');
    const respuesta = await peticionAPI(URL_CITAS_GESTION_SW, { accion: 'listar_mecanicos' });

    if (!respuesta || !respuesta.success) {
        selectMecanico.innerHTML = '<option value="">Error al cargar mecánicos</option>';
        return;
    }

    const mecanicosDisponibles = respuesta.datos || [];
    selectMecanico.innerHTML = '<option value="">Sin asignar...</option>';

    mecanicosDisponibles.forEach((m) => {
        const opcion = document.createElement('option');
        opcion.value = m.id;
        opcion.textContent = `${m.nombre} — ${m.especialidad}`;
        selectMecanico.appendChild(opcion);
    });
}

// Pide la cita al servidor y rellena el formulario
async function cargarCita(idCita) {
    const respuesta = await peticionAPI(URL_CITAS_GESTION_SW, {
        accion: 'obtener',
        id: idCita
    });

    if (!respuesta || !respuesta.success) {
        alert(respuesta?.msg || 'No se pudo cargar la cita.');
        window.location.href = 'panelOficina.html';
        return;
    }

    const cita = respuesta.datos;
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
}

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

    const respuesta = await peticionAPI(URL_CITAS_GESTION_SW, {
        accion: 'gestionar',
        id: idCita,
        estado: estado,
        mecanico_id: mecanicoId || null,
        fecha_hora: `${fecha} ${hora}:00`
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        window.location.href = 'panelOficina.html';
    } else {
        alert(respuesta?.msg || 'No se pudo actualizar la cita.');
    }
}

async function actualizarHorasDisponiblesOficina(fecha, horaPreseleccionada = null, excluirId = null) {
    const selectHora = document.getElementById('gestion_hora');
    if (!fecha) {
        selectHora.innerHTML = '<option value="">Selecciona una fecha...</option>';
        return;
    }

    const respuesta = await peticionAPI(URL_CITAS_GESTION_SW, {
        accion: 'horas_ocupadas',
        fecha: fecha,
        excluir_id: excluirId
    });

    const horasOcupadasMin = (respuesta && respuesta.success ? respuesta.datos : []).map(horaAMinutos);
    const tramos = generarTramosHorario();

    selectHora.innerHTML = '<option value="">Selecciona una hora...</option>';

    tramos.forEach((tramo) => {
        const minTramo = horaAMinutos(tramo);
        const opcion = document.createElement('option');
        opcion.value = tramo;

        const ocupada = horasOcupadasMin.some(
            (minOcupada) => Math.abs(minTramo - minOcupada) < MARGEN_MINUTOS_TALLER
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
