// Controlador JS de la pantalla Ver / Imprimir Factura (Oficina y Cliente) - FerraMotors

const URL_FACTURAS_VER_SW = '../../backend/endpoints/facturas_sw.php';

document.addEventListener('DOMContentLoaded', async () => {
    // Sin rol fijo: entran cliente, oficina y administrador. El servidor decide qué factura puede ver cada uno
    const usuario = await verificarSesion();
    if (!usuario) return;

    // El ID de la factura llega en la URL: verFactura.html?id=3
    const idFactura = new URLSearchParams(window.location.search).get('id');
    if (!idFactura) {
        window.history.back();
        return;
    }

    await cargarFactura(idFactura);
});

// Pide el detalle a facturas_sw.php y pinta el documento con generarHtmlFactura() de componentes.js
async function cargarFactura(idFactura) {
    const contenedor = document.getElementById('contenedorDocumentoFactura');

    const respuesta = await peticionAPI(URL_FACTURAS_VER_SW, {
        accion: 'detalle',
        id: idFactura
    });

    if (!respuesta || !respuesta.success || !respuesta.datos) {
        contenedor.innerHTML = `<p>${respuesta?.msg || 'No se pudo cargar la factura.'}</p>`;
        return;
    }

    document.title = 'FerraMotors - Factura ' + respuesta.datos.numero_factura;
    contenedor.innerHTML = generarHtmlFactura(respuesta.datos);
}
