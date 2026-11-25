function formatearFechaHora(fechaSql) {
    if (!fechaSql) return '-';
    const partes = fechaSql.split(' ');
    const fecha = partes[0].split('-').reverse().join('/');
    const hora = partes[1] ? partes[1].slice(0, 5) : '';
    return `${fecha} ${hora}`.trim();
}

function formatearEuros(valor) {
    const num = parseFloat(valor || 0);
    return `${num.toFixed(2)} €`;
}

function badgeEstadoCita(estado) {
    switch (estado) {
        case 'pendiente':
            return '<span class="pillEstado estadoPendiente">Pendiente</span>';
        case 'en_proceso':
            return '<span class="pillEstado estadoEnProceso">En Proceso</span>';
        case 'completada':
            return '<span class="pillEstado estadoFinalizada">Completada</span>';
        case 'cancelada':
            return '<span class="pillEstado estadoCancelada">Cancelada</span>';
        default:
            return `<span class="pillEstado">${estado}</span>`;
    }
}

function badgeEstadoPago(estado) {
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