// Controlador JS del Panel de Administración (Usuarios y Roles) - FerraMotors

const URL_USUARIOS_ADMIN_SW = '../../backend/endpoints/usuarios_sw.php';

let usuariosCargados = [];
let paginaUsuariosActual = 1;

document.addEventListener('DOMContentLoaded', async () => {
    const admin = await verificarSesion('administrador');
    if (!admin) return;

    await cargarUsuariosAdmin(1);

    const inputBuscarUsuario = document.getElementById('buscarUsuarioAdmin');
    if (inputBuscarUsuario) {
        inputBuscarUsuario.addEventListener('input', () => {
            paginaUsuariosActual = 1;
            cargarUsuariosAdmin(1);
        });
    }
});

// ============================================================================
// USUARIOS Y ROLES (PAGINACIÓN EN PHP CADA 5 REGISTROS)
// ============================================================================
async function cargarUsuariosAdmin(pagina = 1) {
    paginaUsuariosActual = pagina;
    const buscar = document.getElementById('buscarUsuarioAdmin').value;
    const cuerpoTabla = document.getElementById('cuerpoTablaUsuariosAdmin');
    const divPaginacion = document.getElementById('paginacionUsuariosAdmin');

    const respuesta = await peticionAPI(URL_USUARIOS_ADMIN_SW, {
        accion: 'listar',
        buscar: buscar,
        pagina: paginaUsuariosActual
    });

    if (!respuesta || !respuesta.success) {
        cuerpoTabla.innerHTML = `<tr><td colspan="6">${respuesta?.msg || 'No se pudieron cargar los usuarios.'}</td></tr>`;
        return;
    }

    usuariosCargados = respuesta.datos || [];
    document.getElementById('contadorUsuariosAdmin').textContent = respuesta.totalRegistros ?? usuariosCargados.length;

    if (usuariosCargados.length === 0) {
        cuerpoTabla.innerHTML = '<tr><td colspan="6">No se encontraron usuarios.</td></tr>';
        if (divPaginacion) divPaginacion.innerHTML = '';
        return;
    }

    cuerpoTabla.innerHTML = '';
    usuariosCargados.forEach((u) => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td>${u.id}</td>
            <td><strong>${u.nombre}</strong></td>
            <td>${u.email}</td>
            <td>${u.telefono}</td>
            <td>${u.rol}</td>
            <td>
                <button type="button" class="botonSecundario" onclick="window.location.href = 'editarUsuario.html?id=${u.id}'">Editar / Rol</button>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });

    pintarBotonesPaginacion(divPaginacion, respuesta.paginaActual, respuesta.totalPaginas, 'cargarUsuariosAdmin');
}
