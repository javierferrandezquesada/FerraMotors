const URL_CITAS_OFICINA_SW = '../../backend/endpoints/citas_sw.php';

let citasCargadas = [];
let paginaCitasActual = 1;

document.addEventListener('DOMContentLoaded', async () => {
    const usuario = await verificarSesion('oficina');
    if (!usuario) return;

    await cargarCitasOficina(1);

    const filtroEstado = document.getElementById('filtroEstadoOficina');
    if (filtroEstado) {
        filtroEstado.addEventListener('change', () => {
            paginaCitasActual = 1;
            cargarCitasOficina(1);
        });
    }
});

// ============================================================================
// CITAS (PAGINACIÓN EN PHP CADA 5 REGISTROS)
// ============================================================================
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
    document.getElementById('contadorCitasOficina').textContent = respuesta.totalRegistros ?? citasCargadas.length;
    renderizarTablaCitasOficina(citasCargadas);
    pintarBotonesPaginacion(divPaginacion, respuesta.paginaActual, respuesta.totalPaginas, 'cargarCitasOficina');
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
                <button type="button" class="botonSecundario" onclick="window.location.href = 'gestionarCita.html?id=${c.id}'">Gestionar</button>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });
}
