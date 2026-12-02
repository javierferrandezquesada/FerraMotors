const URL_CITAS_OFICINA_SW = '../../backend/endpoints/citas_sw.php';
const URL_USUARIOS_OFICINA_SW = '../../backend/endpoints/usuarios_sw.php';
const URL_VEHICULOS_OFICINA_SW = '../../backend/endpoints/vehiculos_sw.php';

let citasCargadas = [];
let mecanicosDisponibles = [];
let usuariosCargados = [];
let paginaCitasActual = 1;
let paginaUsuariosActual = 1;
let paginaVehiculosActual = 1;

function adaptarIframeFacturacion() {
    const iframe = document.getElementById('iframeFacturacion');
    if (!iframe) return;

    const aplicarEstilos = () => {
        const doc = iframe.contentDocument;
        if (!doc || !doc.body) return;

        const cabeceraIframe = doc.querySelector('.cabeceraPanel');
        if (cabeceraIframe) {
            cabeceraIframe.style.display = 'none';
        }
        doc.body.style.background = 'transparent';
    };

    iframe.addEventListener('load', aplicarEstilos);
    aplicarEstilos();
}

document.addEventListener('DOMContentLoaded', async () => {
    const usuario = await verificarSesion();
    if (!usuario || !['oficina', 'administrador'].includes(usuario.rol)) {
        expulsarALogin();
        return;
    }

    const spanRol = document.getElementById('rolUsuarioOficina');
    if (spanRol) {
        spanRol.textContent = usuario.rol === 'administrador' ? 'Administrador' : 'Oficina';
    }

    adaptarIframeFacturacion();
    await cargarMecanicos();
    await cargarCitasOficina(1);

    const filtroEstado = document.getElementById('filtroEstadoOficina');
    if (filtroEstado) {
        filtroEstado.addEventListener('change', () => {
            paginaCitasActual = 1;
            cargarCitasOficina(1);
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

    const formCrearUsuario = document.getElementById('formularioCrearUsuarioOficina');
    if (formCrearUsuario) {
        formCrearUsuario.addEventListener('submit', (event) => {
            event.preventDefault();
            crearUsuarioOficina();
        });
    }

    const formEditarUsuario = document.getElementById('formularioEditarUsuarioOficina');
    if (formEditarUsuario) {
        formEditarUsuario.addEventListener('submit', (event) => {
            event.preventDefault();
            guardarEdicionUsuarioOficina();
        });
    }

    const inputBuscarUsuario = document.getElementById('buscarUsuarioOficina');
    if (inputBuscarUsuario) {
        inputBuscarUsuario.addEventListener('input', () => {
            paginaUsuariosActual = 1;
            cargarUsuariosOficina(1);
        });
    }

    const btnBuscarVehiculos = document.getElementById('btnBuscarVehiculosOficina');
    if (btnBuscarVehiculos) {
        btnBuscarVehiculos.addEventListener('click', () => {
            paginaVehiculosActual = 1;
            cargarVehiculosOficina(1);
        });
    }

    const inputBuscarVehiculo = document.getElementById('buscarVehiculoOficina');
    if (inputBuscarVehiculo) {
        inputBuscarVehiculo.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                event.preventDefault();
                paginaVehiculosActual = 1;
                cargarVehiculosOficina(1);
            }
        });
    }
});

async function cambiarSeccionOficina(seccion) {
    const secciones = {
        citas: document.getElementById('seccionOficinaCitas'),
        usuarios: document.getElementById('seccionOficinaUsuarios'),
        vehiculos: document.getElementById('seccionOficinaVehiculos'),
        facturacion: document.getElementById('seccionOficinaFacturacion')
    };
    const pestanas = {
        citas: document.getElementById('tabOficinaCitas'),
        usuarios: document.getElementById('tabOficinaUsuarios'),
        vehiculos: document.getElementById('tabOficinaVehiculos'),
        facturacion: document.getElementById('tabOficinaFacturacion')
    };

    Object.values(secciones).forEach((sec) => sec?.classList.add('oculto'));
    Object.values(pestanas).forEach((tab) => {
        if (tab) tab.className = 'botonPestanaPanel';
    });

    const activa = secciones[seccion] ? seccion : 'citas';
    secciones[activa]?.classList.remove('oculto');
    pestanas[activa]?.classList.add('activa');

    if (activa === 'usuarios') {
        await cargarUsuariosOficina(paginaUsuariosActual);
    } else if (activa === 'vehiculos') {
        await cargarVehiculosOficina(paginaVehiculosActual);
    } else if (activa === 'facturacion') {
        adaptarIframeFacturacion();
    } else {
        await cargarCitasOficina(paginaCitasActual);
    }
}

// ============================================================================
// CITAS (PAGINACIÓN EN PHP CADA 5 REGISTROS)
// ============================================================================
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

async function cargarCitasOficina(pagina = 1) {
    paginaCitasActual = pagina;
    const filtroEstado = document.getElementById('filtroEstadoOficina').value;
    const cuerpoTabla = document.getElementById('cuerpoTablaCitasOficina');
    const divPaginacion = document.getElementById('paginacionCitasOficina');

    const payload = {
        accion: 'listar',
        pagina: paginaCitasActual
    };
    if (filtroEstado) {
        payload.estado = filtroEstado;
    }

    const respuesta = await peticionAPI(URL_CITAS_OFICINA_SW, payload);
    if (!respuesta || !respuesta.success) {
        cuerpoTabla.innerHTML = `<tr><td colspan="7">${respuesta?.msg || 'No se pudieron cargar las citas.'}</td></tr>`;
        return;
    }

    citasCargadas = respuesta.datos || [];
    actualizarResumenCitas(respuesta.resumen, respuesta.totalRegistros ?? citasCargadas.length);
    renderizarTablaCitasOficina(citasCargadas);
    pintarBotonesPaginacion(divPaginacion, respuesta.paginaActual, respuesta.totalPaginas, 'cargarCitasOficina');
}

function actualizarResumenCitas(resumen, totalFiltrado) {
    if (resumen) {
        document.getElementById('resumenPendientes').textContent = resumen.pendiente ?? 0;
        document.getElementById('resumenEnProceso').textContent = resumen.en_proceso ?? 0;
        document.getElementById('resumenCompletadas').textContent = resumen.completada ?? 0;
        document.getElementById('resumenTotal').textContent = totalFiltrado;
    }
    document.getElementById('contadorCitasOficina').textContent = totalFiltrado;
}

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
            <td>${badgeEstadoCita(c.estado)}</td>
            <td>
                <button type="button" class="botonSecundario" onclick="abrirGestionCita(${c.id})">Gestionar</button>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });
}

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

function cerrarPanelGestion() {
    document.getElementById('seccionGestionCita').classList.add('oculto');
    document.getElementById('formularioGestionCita').reset();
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

    const respuesta = await peticionAPI(URL_CITAS_OFICINA_SW, {
        accion: 'gestionar',
        id: idCita,
        estado: estado,
        mecanico_id: mecanicoId || null,
        fecha_hora: `${fecha} ${hora}:00`
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        cerrarPanelGestion();
        await cargarCitasOficina(paginaCitasActual);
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

    const respuesta = await peticionAPI(URL_CITAS_OFICINA_SW, {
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

// ============================================================================
// USUARIOS Y ROLES (PAGINACIÓN EN PHP CADA 5 REGISTROS)
// ============================================================================
async function cargarUsuariosOficina(pagina = 1) {
    paginaUsuariosActual = pagina;
    const buscar = document.getElementById('buscarUsuarioOficina').value;
    const cuerpoTabla = document.getElementById('cuerpoTablaUsuariosOficina');
    const divPaginacion = document.getElementById('paginacionUsuariosOficina');

    const respuesta = await peticionAPI(URL_USUARIOS_OFICINA_SW, {
        accion: 'listar',
        buscar: buscar,
        pagina: paginaUsuariosActual
    });

    if (!respuesta || !respuesta.success) {
        cuerpoTabla.innerHTML = `<tr><td colspan="6">${respuesta?.msg || 'No se pudieron cargar los usuarios.'}</td></tr>`;
        return;
    }

    usuariosCargados = respuesta.datos || [];
    document.getElementById('contadorUsuariosOficina').textContent = respuesta.totalRegistros ?? usuariosCargados.length;

    if (usuariosCargados.length === 0) {
        cuerpoTabla.innerHTML = '<tr><td colspan="6">No se encontraron usuarios.</td></tr>';
        if (divPaginacion) divPaginacion.innerHTML = '';
        return;
    }

    cuerpoTabla.innerHTML = '';
    usuariosCargados.forEach((u) => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${u.id}</td>
            <td><strong>${u.nombre}</strong></td>
            <td>${u.email}</td>
            <td>${u.telefono}</td>
            <td>${u.rol}</td>
            <td>
                <button type="button" class="botonSecundario" onclick="abrirEditarUsuarioOficina(${u.id})">Editar / Rol</button>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });

    pintarBotonesPaginacion(divPaginacion, respuesta.paginaActual, respuesta.totalPaginas, 'cargarUsuariosOficina');
}

async function crearUsuarioOficina() {
    const payload = {
        accion: 'crear',
        nombre: document.getElementById('nuevo_usuario_nombre').value,
        email: document.getElementById('nuevo_usuario_email').value,
        telefono: document.getElementById('nuevo_usuario_telefono').value,
        contrasena: document.getElementById('nuevo_usuario_contrasena').value,
        rol: document.getElementById('nuevo_usuario_rol').value,
        dni: document.getElementById('nuevo_usuario_dni').value,
        especialidad: document.getElementById('nuevo_usuario_especialidad').value
    };

    const respuesta = await peticionAPI(URL_USUARIOS_OFICINA_SW, payload);
    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        document.getElementById('formularioCrearUsuarioOficina').reset();
        toggleCrearUsuarioOficina(false);
        await cargarUsuariosOficina(paginaUsuariosActual);
        await cargarMecanicos();
    } else {
        alert(respuesta?.msg || 'No se pudo crear el usuario.');
    }
}

function abrirEditarUsuarioOficina(idUsuario) {
    const usuario = usuariosCargados.find((u) => Number(u.id) === Number(idUsuario));
    if (!usuario) return;

    document.getElementById('edit_usuario_id_texto').textContent = usuario.id;
    document.getElementById('edit_usuario_id').value = usuario.id;
    document.getElementById('edit_usuario_nombre').value = usuario.nombre;
    document.getElementById('edit_usuario_email').value = usuario.email;
    document.getElementById('edit_usuario_telefono').value = usuario.telefono;
    document.getElementById('edit_usuario_rol').value = usuario.rol;
    document.getElementById('edit_usuario_dni').value = '';
    document.getElementById('edit_usuario_especialidad').value = 'Mecánica General';

    const secEditar = document.getElementById('seccionEditarUsuarioOficina');
    secEditar.classList.remove('oculto');
    secEditar.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function cerrarEditarUsuarioOficina() {
    document.getElementById('seccionEditarUsuarioOficina').classList.add('oculto');
    document.getElementById('formularioEditarUsuarioOficina').reset();
}

async function guardarEdicionUsuarioOficina() {
    const payload = {
        accion: 'actualizar_rol',
        id: document.getElementById('edit_usuario_id').value,
        nombre: document.getElementById('edit_usuario_nombre').value,
        email: document.getElementById('edit_usuario_email').value,
        telefono: document.getElementById('edit_usuario_telefono').value,
        rol: document.getElementById('edit_usuario_rol').value,
        dni: document.getElementById('edit_usuario_dni').value,
        especialidad: document.getElementById('edit_usuario_especialidad').value
    };

    const respuesta = await peticionAPI(URL_USUARIOS_OFICINA_SW, payload);
    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        cerrarEditarUsuarioOficina();
        await cargarUsuariosOficina(paginaUsuariosActual);
        await cargarMecanicos();
    } else {
        alert(respuesta?.msg || 'No se pudo actualizar el usuario.');
    }
}

function toggleCrearUsuarioOficina(forzarEstado = null) {
    const seccion = document.getElementById('seccionCrearUsuarioOficina');
    if (!seccion) return;

    const vaAmostrarse = typeof forzarEstado === 'boolean'
        ? forzarEstado
        : seccion.classList.contains('oculto');

    seccion.classList.toggle('oculto', !vaAmostrarse);
    if (vaAmostrarse) {
        seccion.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

// ============================================================================
// VEHÍCULOS (BUSCADOR Y PAGINACIÓN EN PHP CADA 5 REGISTROS)
// ============================================================================
async function cargarVehiculosOficina(pagina = 1) {
    paginaVehiculosActual = pagina;
    const buscar = document.getElementById('buscarVehiculoOficina').value;
    const cuerpoTabla = document.getElementById('cuerpoTablaVehiculosOficina');
    const divPaginacion = document.getElementById('paginacionVehiculosOficina');

    const respuesta = await peticionAPI(URL_VEHICULOS_OFICINA_SW, {
        accion: 'listar',
        buscar: buscar,
        pagina: paginaVehiculosActual
    });

    if (!respuesta || !respuesta.success) {
        cuerpoTabla.innerHTML = `<tr><td colspan="6">${respuesta?.msg || 'No se pudieron cargar los vehículos.'}</td></tr>`;
        return;
    }

    const vehiculos = respuesta.datos || [];
    document.getElementById('contadorVehiculosOficina').textContent = respuesta.totalRegistros ?? vehiculos.length;

    if (vehiculos.length === 0) {
        cuerpoTabla.innerHTML = '<tr><td colspan="6">No se encontraron vehículos.</td></tr>';
        if (divPaginacion) divPaginacion.innerHTML = '';
        return;
    }

    cuerpoTabla.innerHTML = '';
    vehiculos.forEach((v) => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${v.id}</td>
            <td><strong>${v.matricula}</strong></td>
            <td>${v.marca} ${v.modelo}</td>
            <td>${v.anio}</td>
            <td>${v.tipo}</td>
            <td>${v.propietario}</td>
        `;
        cuerpoTabla.appendChild(fila);
    });

    pintarBotonesPaginacion(divPaginacion, respuesta.paginaActual, respuesta.totalPaginas, 'cargarVehiculosOficina');
}

// ============================================================================
// BARRA DE PAGINACIÓN COMÚN (SIEMPRE VISIBLE CON « ‹ 1 2 › »)
// ============================================================================
function pintarBotonesPaginacion(contenedor, paginaActual, totalPaginas, funcionCallback) {
    if (!contenedor) return;

    const total = Math.max(1, Number(totalPaginas) || 1);
    const actual = Math.min(Math.max(1, Number(paginaActual) || 1), total);
    const estiloBtn = 'width: auto; margin-top: 0; padding: 0.4rem 0.75rem;';
    const estiloDisabled = `${estiloBtn} opacity: 0.45; cursor: not-allowed;`;

    let html = '<div class="paginacion" style="display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap;">';

    // Primera (<<) y Anterior (<)
    html += `<button type="button" class="botonSecundario" style="${actual <= 1 ? estiloDisabled : estiloBtn}" ${actual <= 1 ? 'disabled' : ''} onclick="${funcionCallback}(1)" title="Primera página">&laquo;</button>`;
    html += `<button type="button" class="botonSecundario" style="${actual <= 1 ? estiloDisabled : estiloBtn}" ${actual <= 1 ? 'disabled' : ''} onclick="${funcionCallback}(${actual - 1})" title="Anterior">&lsaquo;</button>`;

    // Números de página (marcando la actual en rojo con botonPrincipal)
    for (let i = 1; i <= total; i++) {
        const clase = i === actual ? 'botonPrincipal' : 'botonSecundario';
        html += `<button type="button" class="${clase}" style="${estiloBtn}" onclick="${funcionCallback}(${i})">${i}</button>`;
    }

    // Siguiente (>) y Última (>>)
    html += `<button type="button" class="botonSecundario" style="${actual >= total ? estiloDisabled : estiloBtn}" ${actual >= total ? 'disabled' : ''} onclick="${funcionCallback}(${actual + 1})" title="Siguiente">&rsaquo;</button>`;
    html += `<button type="button" class="botonSecundario" style="${actual >= total ? estiloDisabled : estiloBtn}" ${actual >= total ? 'disabled' : ''} onclick="${funcionCallback}(${total})" title="Última página">&raquo;</button>`;

    html += `<span style="margin-left: 0.5rem; font-size: 0.85rem; color: var(--text-muted);">Página ${actual} de ${total}</span>`;
    html += '</div>';

    contenedor.innerHTML = html;
}