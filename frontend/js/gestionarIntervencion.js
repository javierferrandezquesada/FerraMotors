// Controlador JS de la pantalla Gestionar Intervención (Mecánico: horas, estado y recambios) - FerraMotors

const URL_CITAS_INTERVENCION_SW = '../../backend/endpoints/citas_sw.php';
const URL_RECAMBIOS_SW = '../../backend/endpoints/recambios_sw.php';

document.addEventListener('DOMContentLoaded', async () => {
    const mecanico = await verificarSesion('mecanico');
    if (!mecanico) return;

    // El ID de la cita llega en la URL: gestionarIntervencion.html?id=12
    const idCita = new URLSearchParams(window.location.search).get('id');
    if (!idCita) {
        window.location.href = 'panelMecanico.html';
        return;
    }

    await cargarIntervencion(idCita);
    await Promise.all([
        cargarCatalogoRecambios(),
        cargarMaterialesCita(idCita)
    ]);

    document.getElementById('formularioHorasMecanico').addEventListener('submit', (event) => {
        event.preventDefault();
        guardarHorasIntervencion();
    });

    document.getElementById('formularioEstadoMecanico').addEventListener('submit', (event) => {
        event.preventDefault();
        guardarEstadoIntervencion();
    });

    document.getElementById('formularioMaterialMecanico').addEventListener('submit', (event) => {
        event.preventDefault();
        asignarMaterialCita();
    });
});

// Pide las citas del mecánico (el servidor solo devuelve las suyas) y busca la de la URL
async function cargarIntervencion(idCita) {
    const respuesta = await peticionAPI(URL_CITAS_INTERVENCION_SW, { accion: 'listar' });
    if (!respuesta || !respuesta.success) {
        alert(respuesta?.msg || 'No se pudo cargar la intervención.');
        window.location.href = 'panelMecanico.html';
        return;
    }

    const cita = (respuesta.datos || []).find((c) => Number(c.id) === Number(idCita));
    if (!cita) {
        alert('Esta intervención no existe o no está asignada a ti.');
        window.location.href = 'panelMecanico.html';
        return;
    }

    document.getElementById('intervencion_id').value = cita.id;
    document.getElementById('mecanico_horas_trabajo').value = parseFloat(cita.horas_trabajo || 0).toFixed(2);
    document.getElementById('mecanico_estado').value = (cita.estado === 'completada') ? 'completada' : 'en_proceso';
    pintarCabeceraFicha(cita);
}

// Pinta los datos del vehículo, el cliente y la avería
function pintarCabeceraFicha(cita) {
    document.getElementById('detalleOrdenId').textContent = cita.id;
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
}

async function guardarHorasIntervencion() {
    const idCita = document.getElementById('intervencion_id').value;
    const horasTrabajo = document.getElementById('mecanico_horas_trabajo').value;

    if (!idCita || horasTrabajo === '' || parseFloat(horasTrabajo) < 0) {
        alert('Introduce un valor válido para las horas de trabajo.');
        return;
    }

    const respuesta = await peticionAPI(URL_CITAS_INTERVENCION_SW, {
        accion: 'imputar_horas',
        id: idCita,
        horas_trabajo: parseFloat(horasTrabajo)
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        await cargarIntervencion(idCita);
    } else {
        alert(respuesta?.msg || 'No se pudieron guardar las horas de trabajo.');
    }
}

async function guardarEstadoIntervencion() {
    const idCita = document.getElementById('intervencion_id').value;
    const estado = document.getElementById('mecanico_estado').value;
    if (!idCita || !estado) return;

    const respuesta = await peticionAPI(URL_CITAS_INTERVENCION_SW, {
        accion: 'actualizar_estado_mecanico',
        id: idCita,
        estado: estado
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        await cargarIntervencion(idCita);
    } else {
        alert(respuesta?.msg || 'No se pudo actualizar el estado de la reparación.');
    }
}

async function cargarCatalogoRecambios() {
    const selectRecambio = document.getElementById('select_recambio_id');
    const botonAnadir = document.getElementById('botonAnadirMaterial');

    const respuesta = await peticionAPI(URL_RECAMBIOS_SW, { accion: 'listar' });
    if (!respuesta || !respuesta.success) {
        selectRecambio.innerHTML = '<option value="">Error al cargar catálogo de recambios</option>';
        botonAnadir.disabled = true;
        return;
    }

    const recambios = respuesta.datos || [];
    if (recambios.length === 0) {
        selectRecambio.innerHTML = '<option value="">No hay recambios registrados en el inventario</option>';
        botonAnadir.disabled = true;
        return;
    }

    selectRecambio.innerHTML = '<option value="">Selecciona un recambio...</option>';
    botonAnadir.disabled = false;

    recambios.forEach((r) => {
        const opcion = document.createElement('option');
        opcion.value = r.id;
        opcion.textContent = `[${r.codigo}] ${r.nombre} — ${formatearEuros(r.precio)} (Stock: ${r.stock} uds.)`;
        if (Number(r.stock) <= 0) {
            opcion.disabled = true;
            opcion.textContent += ' [AGOTADO]';
        }
        selectRecambio.appendChild(opcion);
    });
}

async function cargarMaterialesCita(idCita) {
    const cuerpoMateriales = document.getElementById('cuerpoTablaMaterialesCita');
    const totalSpan = document.getElementById('totalMaterialesCita');

    const respuesta = await peticionAPI(URL_RECAMBIOS_SW, {
        accion: 'listar_cita',
        cita_id: idCita
    });

    if (!respuesta || !respuesta.success) {
        cuerpoMateriales.innerHTML = `<tr><td colspan="6">${respuesta?.msg || 'No se pudieron cargar los materiales.'}</td></tr>`;
        totalSpan.textContent = formatearEuros(0);
        return;
    }

    const materiales = respuesta.datos || [];
    if (materiales.length === 0) {
        cuerpoMateriales.innerHTML = '<tr><td colspan="6">No se han imputado recambios en esta intervención.</td></tr>';
        totalSpan.textContent = formatearEuros(0);
        return;
    }

    cuerpoMateriales.innerHTML = '';
    let sumaTotal = 0;

    materiales.forEach((m) => {
        const subtotal = parseFloat(m.subtotal || 0);
        sumaTotal += subtotal;

        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>${m.codigo}</strong></td>
            <td>${m.nombre}</td>
            <td>${formatearEuros(m.precio)}</td>
            <td>${m.cantidad} uds.</td>
            <td><strong>${formatearEuros(subtotal)}</strong></td>
            <td>
                <button type="button" class="botonSecundario" onclick="eliminarMaterialCita(${m.id}, ${idCita})">Quitar</button>
            </td>
        `;
        cuerpoMateriales.appendChild(fila);
    });

    totalSpan.textContent = formatearEuros(sumaTotal);
}

async function asignarMaterialCita() {
    const citaId = document.getElementById('intervencion_id').value;
    const recambioId = document.getElementById('select_recambio_id').value;
    const cantidad = parseInt(document.getElementById('material_cantidad').value, 10);

    if (!citaId || !recambioId || !cantidad || cantidad <= 0) {
        alert('Selecciona un recambio y una cantidad válida.');
        return;
    }

    const respuesta = await peticionAPI(URL_RECAMBIOS_SW, {
        accion: 'asignar',
        cita_id: citaId,
        recambio_id: recambioId,
        cantidad: cantidad
    });

    if (respuesta && respuesta.success) {
        document.getElementById('material_cantidad').value = 1;
        await Promise.all([
            cargarCatalogoRecambios(),
            cargarMaterialesCita(citaId)
        ]);
    } else {
        alert(respuesta?.msg || 'No se pudo asignar el material.');
    }
}

async function eliminarMaterialCita(idRegistro, citaId) {
    if (!confirm('¿Retirar este recambio de la intervención y devolver las unidades al stock?')) {
        return;
    }

    const respuesta = await peticionAPI(URL_RECAMBIOS_SW, {
        accion: 'eliminar',
        id: idRegistro,
        cita_id: citaId
    });

    if (respuesta && respuesta.success) {
        await Promise.all([
            cargarCatalogoRecambios(),
            cargarMaterialesCita(citaId)
        ]);
    } else {
        alert(respuesta?.msg || 'No se pudo retirar el material.');
    }
}
