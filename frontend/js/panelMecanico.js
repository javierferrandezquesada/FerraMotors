// Controlador JS para el Panel de Mecánico (Hoja de Trabajo, Horas y Materiales) - FerraMotors

const URL_CITAS_MECANICO_SW = '../../backend/endpoints/citas_sw.php';
const URL_RECAMBIOS_SW = '../../backend/endpoints/recambios_sw.php';

let intervencionesAsignadas = [];
let citaActiva = null;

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

    const formHoras = document.getElementById('formularioHorasMecanico');
    if (formHoras) {
        formHoras.addEventListener('submit', (event) => {
            event.preventDefault();
            guardarHorasIntervencion();
        });
    }

    const formEstado = document.getElementById('formularioEstadoMecanico');
    if (formEstado) {
        formEstado.addEventListener('submit', (event) => {
            event.preventDefault();
            guardarEstadoIntervencion();
        });
    }

    const formMaterial = document.getElementById('formularioMaterialMecanico');
    if (formMaterial) {
        formMaterial.addEventListener('submit', (event) => {
            event.preventDefault();
            asignarMaterialCita();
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

    // Si hay una ficha abierta, refrescar su cabecera con los datos actualizados
    if (citaActiva) {
        const citaActualizada = intervencionesAsignadas.find((c) => Number(c.id) === Number(citaActiva.id));
        if (citaActualizada) {
            citaActiva = citaActualizada;
            pintarCabeceraFicha(citaActualizada);
        }
    }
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
                <button type="button" class="botonSecundario" onclick="abrirFichaIntervencion(${c.id})">Gestionar</button>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });
}

// Pinta los datos descriptivos de la orden de trabajo en el panel superior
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

// Muestra la ficha completa de la intervención con horas y materiales
async function abrirFichaIntervencion(idCita) {
    const cita = intervencionesAsignadas.find((c) => Number(c.id) === Number(idCita));
    if (!cita) return;

    citaActiva = cita;

    const seccionDetalle = document.getElementById('seccionDetalleIntervencion');
    document.getElementById('intervencion_id').value = cita.id;
    document.getElementById('horas_cita_id').value = cita.id;
    document.getElementById('material_cita_id').value = cita.id;

    document.getElementById('mecanico_horas_trabajo').value = parseFloat(cita.horas_trabajo || 0).toFixed(2);
    document.getElementById('mecanico_estado').value = (cita.estado === 'completada') ? 'completada' : 'en_proceso';

    pintarCabeceraFicha(cita);

    await Promise.all([
        cargarCatalogoRecambios(),
        cargarMaterialesCita(cita.id)
    ]);

    seccionDetalle.classList.remove('oculto');
    seccionDetalle.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// Oculta la ficha de detalle
function cerrarFichaIntervencion() {
    citaActiva = null;
    document.getElementById('seccionDetalleIntervencion').classList.add('oculto');
    document.getElementById('formularioHorasMecanico').reset();
    document.getElementById('formularioEstadoMecanico').reset();
    document.getElementById('formularioMaterialMecanico').reset();
}

// Guarda las horas de trabajo imputadas en la cita
async function guardarHorasIntervencion() {
    const idCita = document.getElementById('horas_cita_id').value;
    const horasTrabajo = document.getElementById('mecanico_horas_trabajo').value;

    if (!idCita || horasTrabajo === '' || parseFloat(horasTrabajo) < 0) {
        alert('Introduce un valor válido para las horas de trabajo.');
        return;
    }

    const respuesta = await peticionAPI(URL_CITAS_MECANICO_SW, {
        accion: 'imputar_horas',
        id: idCita,
        horas_trabajo: parseFloat(horasTrabajo)
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        await cargarHojaTrabajo();
    } else {
        alert(respuesta?.msg || 'No se pudieron guardar las horas de trabajo.');
    }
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
        await cargarHojaTrabajo();
    } else {
        alert(respuesta?.msg || 'No se pudo actualizar el estado de la reparación.');
    }
}

// Carga el catálogo de piezas del inventario en el selector
async function cargarCatalogoRecambios() {
    const selectRecambio = document.getElementById('select_recambio_id');
    const botonAnadir = document.getElementById('botonAnadirMaterial');

    const respuesta = await peticionAPI(URL_RECAMBIOS_SW, { accion: 'listar' });

    if (!respuesta || !respuesta.success) {
        selectRecambio.innerHTML = '<option value="">Error al cargar catálogo de recambios</option>';
        if (botonAnadir) botonAnadir.disabled = true;
        return;
    }

    const recambios = respuesta.datos || [];

    if (recambios.length === 0) {
        selectRecambio.innerHTML = '<option value="">No hay recambios registrados en el inventario</option>';
        if (botonAnadir) botonAnadir.disabled = true;
        return;
    }

    selectRecambio.innerHTML = '<option value="">Selecciona un recambio...</option>';
    if (botonAnadir) botonAnadir.disabled = false;

    recambios.forEach((r) => {
        const opcion = document.createElement('option');
        opcion.value = r.id;
        opcion.textContent = `[${r.codigo}] ${r.nombre} — ${parseFloat(r.precio).toFixed(2)} € (Stock: ${r.stock} uds.)`;
        if (Number(r.stock) <= 0) {
            opcion.disabled = true;
            opcion.textContent += ' [AGOTADO]';
        }
        selectRecambio.appendChild(opcion);
    });
}

// Carga la tabla de materiales ya consumidos en la intervención seleccionada
async function cargarMaterialesCita(idCita) {
    const cuerpoMateriales = document.getElementById('cuerpoTablaMaterialesCita');
    const totalSpan = document.getElementById('totalMaterialesCita');

    const respuesta = await peticionAPI(URL_RECAMBIOS_SW, {
        accion: 'listar_cita',
        cita_id: idCita
    });

    if (!respuesta || !respuesta.success) {
        cuerpoMateriales.innerHTML = `<tr><td colspan="6">${respuesta?.msg || 'No se pudieron cargar los materiales.'}</td></tr>`;
        totalSpan.textContent = '0.00 €';
        return;
    }

    const materiales = respuesta.datos || [];

    if (materiales.length === 0) {
        cuerpoMateriales.innerHTML = '<tr><td colspan="6">No se han imputado recambios en esta intervención.</td></tr>';
        totalSpan.textContent = '0.00 €';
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
            <td>${parseFloat(m.precio).toFixed(2)} €</td>
            <td>${m.cantidad} uds.</td>
            <td><strong>${subtotal.toFixed(2)} €</strong></td>
            <td>
                <button type="button" class="botonSecundario" onclick="eliminarMaterialCita(${m.id}, ${idCita})">Quitar</button>
            </td>
        `;
        cuerpoMateriales.appendChild(fila);
    });

    totalSpan.textContent = `${sumaTotal.toFixed(2)} €`;
}

// Asigna un recambio a la orden de trabajo y descuenta el stock
async function asignarMaterialCita() {
    const citaId = document.getElementById('material_cita_id').value;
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

// Retira un material de la orden y repone sus unidades en el inventario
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