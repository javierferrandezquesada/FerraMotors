// Controlador JS del Panel de Mecánico (Hoja de Trabajo) - FerraMotors
// El botón "Gestionar" lleva a gestionarIntervencion.html?id=..., donde se imputan horas, estado y recambios

const URL_CITAS_MECANICO_SW = '../../backend/endpoints/citas_sw.php';

document.addEventListener('DOMContentLoaded', async () => {
    const mecanico = await verificarSesion('mecanico');
    if (!mecanico) return;

    await cargarHojaTrabajo();

    const filtroEstado = document.getElementById('filtroEstadoMecanico');
    if (filtroEstado) {
        filtroEstado.addEventListener('change', cargarHojaTrabajo);
    }
});

// Solicita las citas asignadas al mecánico autenticado
async function cargarHojaTrabajo() {
    const filtroEstado = document.getElementById('filtroEstadoMecanico').value;
    const cuerpoTabla = document.getElementById('cuerpoTablaMecanico');

    const datosEnvio = { accion: 'listar' };
    if (filtroEstado) {
        datosEnvio.estado = filtroEstado;
    }

    const respuesta = await peticionAPI(URL_CITAS_MECANICO_SW, datosEnvio);
    if (!respuesta || !respuesta.success) {
        cuerpoTabla.innerHTML = `<tr><td colspan="8">${respuesta?.msg || 'No se pudo cargar tu hoja de trabajo.'}</td></tr>`;
        return;
    }

    renderizarTablaMecanico(respuesta.datos || []);
}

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
            <td>${badgeEstadoCita(c.estado)}</td>
            <td>
                <button type="button" class="botonSecundario" onclick="window.location.href = 'gestionarIntervencion.html?id=${c.id}'">Gestionar</button>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });
}
