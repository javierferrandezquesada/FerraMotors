// Controlador JS de la pantalla Editar Mis Datos (Cliente) - FerraMotors

document.addEventListener('DOMContentLoaded', async () => {
    // No hace falta id en la URL: el servidor sabe quién es el cliente por su token
    const cliente = await verificarSesion('cliente');
    if (!cliente) return;

    // Rellenar el formulario con los datos actuales del cliente
    document.getElementById('perfil_nombre').value = cliente.nombre;
    document.getElementById('perfil_telefono').value = cliente.telefono || '';
    document.getElementById('perfil_dni').value = cliente.dni || '';

    const formulario = document.getElementById('formularioEditarPerfil');
    formulario.addEventListener('submit', (event) => {
        event.preventDefault();
        guardarPerfil();
    });
});

// Envía los nuevos datos a auth_sw.php y vuelve a Mi Perfil
async function guardarPerfil() {
    const respuesta = await peticionAPI(URL_AUTH_SW, {
        accion: 'actualizar_perfil',
        nombre: document.getElementById('perfil_nombre').value.trim(),
        telefono: document.getElementById('perfil_telefono').value.trim(),
        dni: document.getElementById('perfil_dni').value.trim()
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        window.location.href = 'panelCliente.html';
    } else {
        alert(respuesta?.msg || 'No se pudieron actualizar tus datos.');
    }
}
