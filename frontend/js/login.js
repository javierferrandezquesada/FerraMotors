const formularioLogin = document.getElementById("formularioLogin");
const correoElectronico = document.getElementById("correoElectronico");
const contrasena = document.getElementById("contrasena");

if (formularioLogin) {
    formularioLogin.addEventListener("submit", (event) => {
        event.preventDefault();
        hacerLogin();
    });
}

function hacerLogin() {
    const datosLogin = {
        accion: "login",
        email: correoElectronico.value,
        contrasena: contrasena.value
    };

    fetch('../../backend/endpoints/auth_sw.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(datosLogin)
    })
    .then(response => response.json())
    .then(resultado => {
        console.log('Respuesta:', resultado);

        if (resultado.success) {
            localStorage.setItem('auth_token', resultado.datos.token);
            localStorage.setItem('usuario_nombre', resultado.datos.nombre);
            localStorage.setItem('usuario_email', resultado.datos.email);
            localStorage.setItem('usuario_rol', resultado.datos.rol);

            window.location.href = 'panelCliente.html';
        } else {
            alert(resultado.msg);
        }
    })
    .catch(error => console.error('Error:', error));
}