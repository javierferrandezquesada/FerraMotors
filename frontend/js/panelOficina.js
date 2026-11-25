const URL_CITAS_OFICINA_SW = '../../backend/endpoints/citas_sw.php';
const URL_USUARIOS_OFICINA_SW = '../../backend/endpoints/usuarios_sw.php';
const URL_VEHICULOS_OFICINA_SW = '../../backend/endpoints/vehiculos_sw.php';

const FRANJAS_HORARIAS_OFICINA = [
    { inicio: '09:00', fin: '14:00' },
    { inicio: '16:00', fin: '20:00' }
];
const MARGEN_MINUTOS_OFICINA = 30;

let citasCargadas = [];
let mecanicosDisponibles = [];
let usuariosCargados = [];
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

    adaptarIframeFacturacion();
    await cargarMecanicos();
    await cargarCitasOficina();

    const filtroEstado = document.getElementById('filtroEstadoOficina');
    if (filtroEstado) {
        filtroEstado.addEventListener('change', cargarCitasOficina);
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
        inputBuscarUsuario.addEventListener('input', cargarUsuariosOficina);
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

// Cambia entre Citas, Usuarios, Vehículos y Facturación manteniendo el estilo de pestaña
async function cambiarSeccionOficina(seccion) {
    const secCitas = document.getElementById('seccionOficinaCitas');
    const secUsuarios = document.getElementById('seccionOficinaUsuarios');
    const secVehiculos = document.getElementById('seccionOficinaVehiculos');
    const secFacturacion = document.getElementById('seccionOficinaFacturacion');

    const tabCitas = document.getElementById('tabOficinaCitas');
    const tabUsuarios = document.getElementById('tabOficinaUsuarios');
    const tabVehiculos = document.getElementById('tabOficinaVehiculos');
    const tabFacturacion = document.getElementById('tabOficinaFacturacion');

    secCitas?.classList.add('oculto');
    secUsuarios?.classList.add('oculto');
    secVehiculos?.classList.add('oculto');
    secFacturacion?.classList.add('oculto');

    if (tabCitas) tabCitas.className = 'botonPestanaPanel';
    if (tabUsuarios) tabUsuarios.className = 'botonPestanaPanel';
    if (tabVehiculos) tabVehiculos.className = 'botonPestanaPanel';
    if (tabFacturacion) tabFacturacion.className = 'botonPestanaPanel';

    if (seccion === 'usuarios') {
        secUsuarios?.classList.remove('oculto');
        tabUsuarios?.classList.add('activa');
        await cargarUsuariosOficina();
    } else if (seccion === 'vehiculos') {
        secVehiculos?.classList.remove('oculto');
        tabVehiculos?.classList.add('activa');
        await cargarVehiculosOficina(paginaVehiculosActual);
    } else if (seccion === 'facturacion') {
        secFacturacion?.classList.remove('oculto');
        tabFacturacion?.classList.add('activa');
        adaptarIframeFacturacion();
    } else {
        secCitas?.classList.remove('oculto');
        tabCitas?.classList.add('activa');
        await cargarCitasOficina();
    }
}

// ============================================================================
// CITAS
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
        await cargarCitasOficina();
    } else {
        alert(respuesta?.msg || 'No se pudo actualizar la cita.');
    }
}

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

// ============================================================================
// USUARIOS Y ROLES
// ============================================================================
async function cargarUsuariosOficina() {
    const buscar = document.getElementById('buscarUsuarioOficina').value;
    const cuerpoTabla = document.getElementById('cuerpoTablaUsuariosOficina');

    const respuesta = await peticionAPI(URL_USUARIOS_OFICINA_SW, {
        accion: 'listar',
        buscar: buscar
    });

    if (!respuesta || !respuesta.success) {
        cuerpoTabla.innerHTML = `<tr><td colspan="6">${respuesta?.msg || 'No se pudieron cargar los usuarios.'}</td></tr>`;
        return;
    }

    usuariosCargados = respuesta.datos || [];
    document.getElementById('contadorUsuariosOficina').textContent = usuariosCargados.length;

    if (usuariosCargados.length === 0) {
        cuerpoTabla.innerHTML = '<tr><td colspan="6">No se encontraron usuarios.</td></tr>';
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
        await cargarUsuariosOficina();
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
        await cargarUsuariosOficina();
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
// VEHÍCULOS (BUSCADOR Y PAGINACIÓN DESDE PHP)
// ============================================================================
async function cargarVehiculosOficina(pagina = 1) {
    paginaVehiculosActual = pagina;
    const buscar = document.getElementById('buscarVehiculoOficina').value;
    const cuerpoTabla = document.getElementById('cuerpoTablaVehiculosOficina');
    const divPaginacion = document.getElementById('paginacionVehiculosOficina');

    const respuesta = await peticionAPI(URL_VEHICULOS_OFICINA_SW, {
        accion: 'listar',
        buscar: buscar,
        pagina: paginaVehiculosActual,
        por_pagina: 6
    });

    if (!respuesta || !respuesta.success) {
        cuerpoTabla.innerHTML = `<tr><td colspan="6">${respuesta?.msg || 'No se pudieron cargar los vehículos.'}</td></tr>`;
        return;
    }

    const vehiculos = respuesta.datos || [];
    document.getElementById('contadorVehiculosOficina').textContent = respuesta.totalRegistros ?? vehiculos.length;

    if (vehiculos.length === 0) {
        cuerpoTabla.innerHTML = '<tr><td colspan="6">No se encontraron vehículos.</td></tr>';
        divPaginacion.innerHTML = '';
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

    pintarBotonesPaginacion(divPaginacion, respuesta.paginaActual, respuesta.totalPaginas);
}

function pintarBotonesPaginacion(contenedor, paginaActual, totalPaginas) {
    if (!contenedor || totalPaginas <= 1) {
        if (contenedor) contenedor.innerHTML = '';
        return;
    }

    let html = '<div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">';
    for (let i = 1; i <= totalPaginas; i++) {
        const clase = i === paginaActual ? 'botonPrincipal' : 'botonSecundario';
        html += `<button type="button" class="${clase}" style="width: auto; margin-top: 0; padding: 0.45rem 0.85rem;" onclick="cargarVehiculosOficina(${i})">${i}</button>`;
    }
    html += '</div>';
    contenedor.innerHTML = html;
}