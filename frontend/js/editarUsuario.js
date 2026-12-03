// Controlador JS de la pantalla Editar Usuario / Rol (Administrador) - FerraMotors

const URL_USUARIOS_EDITAR_SW = '../../backend/endpoints/usuarios_sw.php';

document.addEventListener('DOMContentLoaded', async () => {
    const admin = await verificarSesion('administrador');
    if (!admin) return;

    // El ID del usuario llega en la URL: editarUsuario.html?id=5
    const idUsuario = new URLSearchParams(window.location.search).get('id');
    if (!idUsuario) {
        window.location.href = 'panelAdmin.html';
        return;
    }

    await cargarUsuario(idUsuario);

    const formulario = document.getElementById('formularioEditarUsuario');
    if (formulario) {
        formulario.addEventListener('submit', (event) => {
            event.preventDefault();
            guardarUsuario();
        });
    }
});

// Pide los datos del usuario al servidor y rellena el formulario
async function cargarUsuario(idUsuario) {
    const respuesta = await peticionAPI(URL_USUARIOS_EDITAR_SW, {
        accion: 'obtener',
        id: idUsuario
    });

    if (!respuesta || !respuesta.success) {
        alert(respuesta?.msg || 'No se pudo cargar el usuario.');
        window.location.href = 'panelAdmin.html';
        return;
    }

    const u = respuesta.datos;
    document.getElementById('edit_usuario_id_texto').textContent = u.id;
    document.getElementById('edit_usuario_id').value = u.id;
    document.getElementById('edit_usuario_nombre').value = u.nombre;
    document.getElementById('edit_usuario_email').value = u.email;
    document.getElementById('edit_usuario_telefono').value = u.telefono;
    document.getElementById('edit_usuario_rol').value = u.rol;
}

// Guarda los datos y el rol con actualizar_rol y vuelve al listado
async function guardarUsuario() {
    const respuesta = await peticionAPI(URL_USUARIOS_EDITAR_SW, {
        accion: 'actualizar_rol',
        id: document.getElementById('edit_usuario_id').value,
        nombre: document.getElementById('edit_usuario_nombre').value,
        email: document.getElementById('edit_usuario_email').value,
        telefono: document.getElementById('edit_usuario_telefono').value,
        rol: document.getElementById('edit_usuario_rol').value,
        dni: document.getElementById('edit_usuario_dni').value,
        especialidad: document.getElementById('edit_usuario_especialidad').value
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        window.location.href = 'panelAdmin.html';
    } else {
        alert(respuesta?.msg || 'No se pudo actualizar el usuario.');
    }
}
