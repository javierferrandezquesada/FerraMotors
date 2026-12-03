// Controlador JS de la pantalla Crear Usuario (Administrador) - FerraMotors

const URL_USUARIOS_REGISTRO_SW = '../../backend/endpoints/usuarios_sw.php';

document.addEventListener('DOMContentLoaded', async () => {
    const admin = await verificarSesion('administrador');
    if (!admin) return;

    const formulario = document.getElementById('formularioRegistroUsuario');
    if (formulario) {
        formulario.addEventListener('submit', (event) => {
            event.preventDefault();
            crearUsuario();
        });
    }
});

// Envía el alta a usuarios_sw.php y vuelve al listado de usuarios
async function crearUsuario() {
    const respuesta = await peticionAPI(URL_USUARIOS_REGISTRO_SW, {
        accion: 'crear',
        nombre: document.getElementById('nuevo_usuario_nombre').value,
        email: document.getElementById('nuevo_usuario_email').value,
        telefono: document.getElementById('nuevo_usuario_telefono').value,
        contrasena: document.getElementById('nuevo_usuario_contrasena').value,
        rol: document.getElementById('nuevo_usuario_rol').value,
        dni: document.getElementById('nuevo_usuario_dni').value,
        especialidad: document.getElementById('nuevo_usuario_especialidad').value
    });

    if (respuesta && respuesta.success) {
        alert(respuesta.msg);
        window.location.href = 'panelAdmin.html';
    } else {
        alert(respuesta?.msg || 'No se pudo crear el usuario.');
    }
}
