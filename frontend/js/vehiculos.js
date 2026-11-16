// Controlador JS para la gestión de vehículos del cliente - FerraMotors

const URL_VEHICULOS_SW = '../../backend/endpoints/vehiculos_sw.php';

const formularioVehiculo = document.getElementById('formularioVehiculo');
const listaVehiculos = document.getElementById('listaVehiculos');
const contadorVehiculos = document.getElementById('contadorVehiculos');

// Verificar sesión al cargar la pantalla y obtener los vehículos del cliente
document.addEventListener('DOMContentLoaded', async () => {
    const cliente = await verificarSesion('cliente');

    if (!cliente) {
        return;
    }

    cargarVehiculos();

    if (formularioVehiculo) {
        formularioVehiculo.addEventListener('submit', (event) => {
            event.preventDefault();
            registrarVehiculo();
        });
    }
});

// Solicita al backend el listado de vehículos del cliente autenticado
async function cargarVehiculos() {
    const respuesta = await peticionAPI(URL_VEHICULOS_SW, { accion: 'listar' });

    if (!respuesta || !respuesta.success) {
        listaVehiculos.innerHTML = `<p>${respuesta?.msg || 'No se pudieron cargar los vehículos.'}</p>`;
        return;
    }

    renderizarVehiculos(respuesta.datos);
}

// Pinta las tarjetas de vehículos en el contenedor HTML
function renderizarVehiculos(vehiculos) {
    contadorVehiculos.textContent = vehiculos.length;

    if (vehiculos.length === 0) {
        listaVehiculos.innerHTML = '<p>Aún no tienes vehículos registrados. Añade el primero desde el formulario.</p>';
        return;
    }

    listaVehiculos.innerHTML = '';

    vehiculos.forEach((v) => {
        const tarjeta = document.createElement('article');
        tarjeta.className = 'itemVehiculo';
        tarjeta.innerHTML = `
            <div class="detallesVehiculo" style="flex: 1;">
                <h4>${v.marca} ${v.modelo} <span class="badgeTipo">${v.tipo}</span></h4>
                <p class="metaVehiculo">Matrícula: <strong>${v.matricula}</strong> | Año: ${v.anio}</p>
            </div>
            <button type="button" class="botonSecundario" onclick="eliminarVehiculo(${v.id})">Eliminar</button>
        `;

        listaVehiculos.appendChild(tarjeta);
    });
}

// Envía los datos del formulario para dar de alta un nuevo vehículo
async function registrarVehiculo() {
    const datosVehiculo = {
        accion: 'registrar',
        matricula: document.getElementById('matricula').value.trim(),
        marca: document.getElementById('marca').value.trim(),
        modelo: document.getElementById('modelo').value.trim(),
        anio: document.getElementById('anio').value,
        tipo: document.getElementById('tipo').value
    };

    const respuesta = await peticionAPI(URL_VEHICULOS_SW, datosVehiculo);

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        formularioVehiculo.reset();
        cargarVehiculos();
    } else {
        alert(respuesta?.msg || 'Error al registrar el vehículo.');
    }
}

// Elimina un vehículo previa confirmación del cliente
async function eliminarVehiculo(idVehiculo) {
    if (!confirm('¿Seguro que deseas eliminar este vehículo?')) {
        return;
    }

    const respuesta = await peticionAPI(URL_VEHICULOS_SW, {
        accion: 'eliminar',
        id: idVehiculo
    });

    if (respuesta && respuesta.success) {
        cargarVehiculos();
    } else {
        alert(respuesta?.msg || 'No se pudo eliminar el vehículo.');
    }
}