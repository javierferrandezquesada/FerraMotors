// Controlador JS para el registro de nuevos clientes - FerraMotors

const formularioRegistro = document.getElementById('formularioRegistro');
const nombreCompleto = document.getElementById('nombreCompleto');
const correoElectronico = document.getElementById('correoElectronico');
const telefono = document.getElementById('telefono');
const dni = document.getElementById('dni');
const contrasena = document.getElementById('contrasena');
const confirmarContrasena = document.getElementById('confirmarContrasena');

if (formularioRegistro) {
    formularioRegistro.addEventListener('submit', (event) => {
        event.preventDefault();
        hacerRegistro();
    });
}

async function hacerRegistro() {
    if (contrasena.value !== confirmarContrasena.value) {
        alert('Las contraseñas no coinciden.');
        return;
    }

    const resultado = await peticionAPI('../../backend/endpoints/auth_sw.php', {
        accion: 'registro',
        nombre: nombreCompleto.value,
        email: correoElectronico.value,
        telefono: telefono.value,
        dni: dni.value,
        contrasena: contrasena.value
    }, false);

    if (resultado && resultado.success) {
        localStorage.setItem('auth_token', resultado.datos.token);
        alert(resultado.msg);
        window.location.href = 'panelCliente.html';
    } else {
        alert(resultado?.msg || 'No se pudo completar el registro.');
    }
}