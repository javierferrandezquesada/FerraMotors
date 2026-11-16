// Controlador JS del Panel Principal de Cliente - FerraMotors

document.addEventListener('DOMContentLoaded', async () => {
    const cliente = await verificarSesion('cliente');

    if (!cliente) {
        return;
    }

    cargarDatosCliente(cliente);
});

// Rellena la tarjeta de bienvenida con los datos reales del cliente
function cargarDatosCliente(cliente) {
    const saludo = document.getElementById('clienteNombreSaludo');
    const dni = document.getElementById('clienteDni');
    const telefono = document.getElementById('clienteTelefono');
    const email = document.getElementById('clienteEmail');

    if (saludo) saludo.textContent = cliente.nombre.split(' ')[0];
    if (dni) dni.textContent = cliente.dni || 'No disponible';
    if (telefono) telefono.textContent = cliente.telefono || 'No disponible';
    if (email) email.textContent = cliente.email;
}