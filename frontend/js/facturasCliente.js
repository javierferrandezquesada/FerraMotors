// Controlador JS para Consulta e Impresión de Facturas del Cliente - FerraMotors

const URL_FACTURAS_CLIENTE_SW = '../../backend/endpoints/facturas_sw.php';

document.addEventListener('DOMContentLoaded', async () => {
    const cliente = await verificarSesion('cliente');

    if (!cliente) {
        return;
    }

    await cargarFacturasCliente();

    const filtroEstado = document.getElementById('filtroEstadoFacturaCliente');
    if (filtroEstado) {
        filtroEstado.addEventListener('change', cargarFacturasCliente);
    }

    const btnCerrarVisor = document.getElementById('botonCerrarVisorCliente');
    if (btnCerrarVisor) {
        btnCerrarVisor.addEventListener('click', () => {
            document.getElementById('seccionDetalleFacturaCliente').classList.add('oculto');
        });
    }

    const btnImprimir = document.getElementById('botonImprimirFacturaCliente');
    if (btnImprimir) {
        btnImprimir.addEventListener('click', () => window.print());
    }
});

// Solicita al backend únicamente las facturas del cliente autenticado
async function cargarFacturasCliente() {
    const filtroEstado = document.getElementById('filtroEstadoFacturaCliente').value;
    const cuerpoTabla = document.getElementById('cuerpoTablaFacturasCliente');

    const payload = { accion: 'listar' };
    if (filtroEstado) {
        payload.estado_pago = filtroEstado;
    }

    const respuesta = await peticionAPI(URL_FACTURAS_CLIENTE_SW, payload);

    if (!respuesta || !respuesta.success) {
        cuerpoTabla.innerHTML = `<tr><td colspan="10">${respuesta?.msg || 'No se pudieron cargar tus facturas.'}</td></tr>`;
        return;
    }

    const facturas = respuesta.datos || [];
    actualizarResumenCliente(facturas);
    renderizarTablaFacturasCliente(facturas);
}

// Actualiza los contadores superiores del cliente
function actualizarResumenCliente(facturas) {
    const pendientes = facturas.filter((f) => f.estado_pago === 'pendiente').length;
    const pagadas = facturas.filter((f) => f.estado_pago === 'pagado').length;
    const importeTotal = facturas
        .filter((f) => f.estado_pago !== 'anulado')
        .reduce((acc, f) => acc + parseFloat(f.total || 0), 0);

    document.getElementById('clienteFacturasPendientes').textContent = pendientes;
    document.getElementById('clienteFacturasPagadas').textContent = pagadas;
    document.getElementById('clienteFacturasTotal').textContent = facturas.length;
    document.getElementById('clienteImporteTotal').textContent = `${importeTotal.toFixed(2)} €`;
    document.getElementById('contadorFacturasCliente').textContent = facturas.length;
}

// Pinta las filas en la tabla de facturas del cliente
function renderizarTablaFacturasCliente(facturas) {
    const cuerpoTabla = document.getElementById('cuerpoTablaFacturasCliente');

    if (facturas.length === 0) {
        cuerpoTabla.innerHTML = '<tr><td colspan="10">Aún no dispones de facturas emitidas.</td></tr>';
        return;
    }

    cuerpoTabla.innerHTML = '';

    facturas.forEach((f) => {
        const fila = document.createElement('tr');
        fila.innerHTML = `
            <td><strong>${f.numero_factura}</strong></td>
            <td>${formatearFechaHora(f.fecha)}</td>
            <td>${f.vehiculo}</td>
            <td><strong>${f.matricula}</strong></td>
            <td>${f.motivo}</td>
            <td>${parseFloat(f.subtotal).toFixed(2)} €</td>
            <td>${parseFloat(f.cuota_iva).toFixed(2)} €</td>
            <td><strong>${parseFloat(f.total).toFixed(2)} €</strong></td>
            <td>${obtenerBadgeEstadoPago(f.estado_pago)}</td>
            <td>
                <button type="button" class="botonSecundario" onclick="verFacturaCliente(${f.id})">Ver / Imprimir</button>
            </td>
        `;
        cuerpoTabla.appendChild(fila);
    });
}

// Obtiene el desglose completo de la factura del cliente y abre su plantilla imprimible
async function verFacturaCliente(facturaId) {
    const respuesta = await peticionAPI(URL_FACTURAS_CLIENTE_SW, {
        accion: 'detalle',
        id: facturaId
    });

    if (!respuesta || !respuesta.success || !respuesta.datos) {
        alert(respuesta?.msg || 'No se pudo cargar el detalle de la factura.');
        return;
    }

    const f = respuesta.datos;
    document.getElementById('visorNumeroFacturaCliente').textContent = f.numero_factura;

    const filasRecambios = (f.lineas_recambios || []).map((r) => `
        <tr>
            <td>${r.codigo}</td>
            <td>${r.nombre}</td>
            <td class="textoDerecha">${r.cantidad} uds.</td>
            <td class="textoDerecha">${parseFloat(r.precio).toFixed(2)} €</td>
            <td class="textoDerecha">${parseFloat(r.subtotal).toFixed(2)} €</td>
        </tr>
    `).join('');

    const contenedor = document.getElementById('contenedorDocumentoFacturaCliente');
    contenedor.innerHTML = `
        <article class="documentoFactura">
            <header class="cabeceraDocumentoFactura">
                <div class="datosTallerFactura">
                    <div class="marcaDocumentoFactura">
                        <img src="../img/logo.png" alt="FerraMotors" class="logoDocumentoFactura">
                        <div>
                            <h2>FERRAMOTORS TALLER MECÁNICO S.L.</h2>
                            <p>CIF: B-54982310 · Polígono Industrial El Campico, Nave 14</p>
                            <p>Tel: 966 123 456 · administracion@ferramotors.es</p>
                        </div>
                    </div>
                </div>
                <div class="metaDocumentoFactura">
                    <span class="etiquetaTipoDocumento">FACTURA OFICIAL</span>
                    <h3>${f.numero_factura}</h3>
                    <p><strong>Fecha emisión:</strong> ${formatearFechaHora(f.fecha)}</p>
                    <p><strong>Orden de trabajo:</strong> #${f.cita_id}</p>
                    <p><strong>Estado:</strong> ${f.estado_pago.toUpperCase()}</p>
                </div>
            </header>

            <section class="gridDatosDocumentoFactura">
                <div class="cajaDatosDocumento">
                    <h4>Datos del Cliente</h4>
                    <p><strong>Nombre:</strong> ${f.cliente_nombre}</p>
                    <p><strong>DNI / NIF:</strong> ${f.cliente_dni}</p>
                    <p><strong>Teléfono:</strong> ${f.cliente_telefono}</p>
                    <p><strong>Email:</strong> ${f.cliente_email}</p>
                </div>
                <div class="cajaDatosDocumento">
                    <h4>Datos del Vehículo e Intervención</h4>
                    <p><strong>Vehículo:</strong> ${f.vehiculo} (${f.vehiculo_tipo} · ${f.vehiculo_anio})</p>
                    <p><strong>Matrícula:</strong> ${f.matricula}</p>
                    <p><strong>Técnico asignado:</strong> ${f.mecanico_nombre}</p>
                    <p><strong>Motivo:</strong> ${f.motivo}</p>
                </div>
            </section>

            <table class="tablaDocumentoFactura">
                <thead>
                    <tr>
                        <th>Referencia</th>
                        <th>Concepto / Descripción</th>
                        <th class="textoDerecha">Cantidad</th>
                        <th class="textoDerecha">Precio Unit.</th>
                        <th class="textoDerecha">Importe</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>MO-TALLER</td>
                        <td>Mano de obra especializada en taller</td>
                        <td class="textoDerecha">${parseFloat(f.horas_trabajo).toFixed(2)} h</td>
                        <td class="textoDerecha">${parseFloat(f.precio_hora).toFixed(2)} €</td>
                        <td class="textoDerecha">${parseFloat(f.importe_mano_obra).toFixed(2)} €</td>
                    </tr>
                    ${filasRecambios}
                </tbody>
            </table>

            <footer class="pieDocumentoFactura">
                <div class="notasLegalesFactura">
                    <p>Garantía de reparación conforme al Real Decreto 1457/1986 regulador de la actividad industrial en talleres de reparación de vehículos automóviles.</p>
                    <p>Gracias por confiar en FerraMotors.</p>
                </div>
                <div class="totalesDocumentoFactura">
                    <div class="lineaTotalFactura">
                        <span>Base Imponible:</span>
                        <strong>${parseFloat(f.subtotal).toFixed(2)} €</strong>
                    </div>
                    <div class="lineaTotalFactura">
                        <span>IVA (${parseFloat(f.iva).toFixed(0)}%):</span>
                        <strong>${parseFloat(f.cuota_iva).toFixed(2)} €</strong>
                    </div>
                    <div class="lineaTotalFactura totalFinal">
                        <span>TOTAL FACTURA:</span>
                        <strong>${parseFloat(f.total).toFixed(2)} €</strong>
                    </div>
                </div>
            </footer>
        </article>
    `;

    const seccionVisor = document.getElementById('seccionDetalleFacturaCliente');
    seccionVisor.classList.remove('oculto');
    seccionVisor.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

function formatearFechaHora(fechaSql) {
    if (!fechaSql) return '-';
    const partes = fechaSql.split(' ');
    const fecha = partes[0].split('-').reverse().join('/');
    const hora = partes[1] ? partes[1].slice(0, 5) : '';
    return `${fecha} ${hora}`.trim();
}

function obtenerBadgeEstadoPago(estado) {
    switch (estado) {
        case 'pendiente':
            return '<span class="pillEstado estadoPendiente">Pendiente</span>';
        case 'pagado':
            return '<span class="pillEstado estadoPagado">Pagada</span>';
        case 'anulado':
            return '<span class="pillEstado estadoAnulado">Anulada</span>';
        default:
            return `<span class="pillEstado">${estado}</span>`;
    }
}