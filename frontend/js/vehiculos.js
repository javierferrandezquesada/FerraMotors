// Controlador JS para el listado y registro de vehículos del cliente - FerraMotors

const URL_VEHICULOS_SW = '../../backend/endpoints/vehiculos_sw.php';

const cuerpoTablaVehiculos = document.getElementById('cuerpoTablaVehiculos');
const contadorVehiculos = document.getElementById('contadorVehiculos');
const formularioVehiculo = document.getElementById('formularioVehiculo');

// Validar sesión al entrar y activar la lógica de la pantalla correspondiente
document.addEventListener('DOMContentLoaded', async () => {
    const cliente = await verificarSesion('cliente');

    if (!cliente) {
        return;
    }

    // Si estamos en vehiculos.html, cargar la tabla
    if (cuerpoTablaVehiculos) {
        cargarVehiculos();
    }

    // Si estamos en registroVehiculo.html, escuchar el envío del formulario
    if (formularioVehiculo) {
        formularioVehiculo.addEventListener('submit', (event) => {
            event.preventDefault();
            registrarVehiculo();
        });
    }
});

// Solicita al backend los vehículos del cliente autenticado
async function cargarVehiculos() {
    const respuesta = await peticionAPI(URL_VEHICULOS_SW, { accion: 'listar' });

    if (!respuesta || !respuesta.success) {
        cuerpoTablaVehiculos.innerHTML = `<tr><td colspan="6">${respuesta?.msg || 'No se pudieron cargar los vehículos.'}</td></tr>`;
        return;
    }

    renderizarTablaVehiculos(respuesta.datos);
}

// Dibuja las filas de vehículos dentro de la tabla HTML
function renderizarTablaVehiculos(vehiculos) {
    if (contadorVehiculos) {
        contadorVehiculos.textContent = vehiculos.length;
    }

    if (vehiculos.length === 0) {
        cuerpoTablaVehiculos.innerHTML = '<tr><td colspan="6">Aún no tienes vehículos registrados. Pulsa en "+ Registrar Vehículo" para añadir el primero.</td></tr>';
        return;
    }

    cuerpoTablaVehiculos.innerHTML = '';

    vehiculos.forEach((v) => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>${v.matricula}</strong></td>
            <td>${v.marca}</td>
            <td>${v.modelo}</td>
            <td>${v.anio}</td>
            <td><span class="badgeTipo">${v.tipo}</span></td>
            <td>
                <button type="button" class="botonSecundario" onclick="eliminarVehiculo(${v.id})">Eliminar</button>
            </td>
        `;
        cuerpoTablaVehiculos.appendChild(fila);
    });
}

// Envía el formulario al backend y vuelve al listado de vehículos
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
        window.location.href = 'vehiculos.html';
    } else {
        alert(respuesta?.msg || 'Error al registrar el vehículo.');
    }
}

// Elimina un vehículo tras confirmación del cliente y recarga la tabla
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