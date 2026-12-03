// Controlador JS de Vehículos de Oficina (buscador y paginación en PHP) - FerraMotors

const URL_VEHICULOS_OFICINA_SW = '../../backend/endpoints/vehiculos_sw.php';

let paginaVehiculosActual = 1;

document.addEventListener('DOMContentLoaded', async () => {
    const usuario = await verificarSesion('oficina');
    if (!usuario) return;

    await cargarVehiculosOficina(1);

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

    renderizarTablaVehiculosOficina(vehiculos);
    pintarBotonesPaginacion(divPaginacion, respuesta.paginaActual, respuesta.totalPaginas, 'cargarVehiculosOficina');
}

function renderizarTablaVehiculosOficina(vehiculos) {
    const cuerpoTabla = document.getElementById('cuerpoTablaVehiculosOficina');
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
}
