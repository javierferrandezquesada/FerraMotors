// Controlador JS de Mi Perfil (panel de Cliente) - FerraMotors
// El botón "Editar Datos" es un enlace normal a editarPerfil.html

document.addEventListener('DOMContentLoaded', async () => {
    const cliente = await verificarSesion('cliente');
    if (!cliente) return;

    cargarDatosCliente(cliente);
});

// Rellena el bloque de información con los datos del cliente
function cargarDatosCliente(cliente) {
    const iniciales = document.getElementById('clienteIniciales');
    const nombreCompleto = document.getElementById('clienteNombreCompleto');
    const dni = document.getElementById('clienteDni');
    const telefono = document.getElementById('clienteTelefono');
    const email = document.getElementById('clienteEmail');

    if (iniciales && cliente.nombre) {
        const partes = cliente.nombre.trim().split(' ');
        iniciales.textContent = (partes.length > 1
            ? partes[0][0] + partes[1][0]
            : partes[0].substring(0, 2)
        ).toUpperCase();
    }

    if (nombreCompleto) nombreCompleto.textContent = cliente.nombre;
    if (dni) dni.textContent = cliente.dni || 'No disponible';
    if (telefono) telefono.textContent = cliente.telefono || 'No disponible';
    if (email) email.textContent = cliente.email;
}
