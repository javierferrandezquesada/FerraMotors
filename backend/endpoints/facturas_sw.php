<?php
/**
 * Servicio Web de Facturación - Endpoint facturas_sw.php
 *
 * Gestiona las peticiones JSON para listar facturas, consultar intervenciones completadas
 * pendientes de facturar, previsualizar importes, emitir facturas y actualizar su estado de pago.
 *
 * @author Javier Ferrández Quesada
 * @version 1.2
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../config/Conexion.php';
require_once '../models/Usuario.php';
require_once '../models/Cliente.php';
require_once '../models/Vehiculo.php';
require_once '../models/Cita.php';
require_once '../models/Factura.php';

$contenido = file_get_contents('php://input');
$datos = json_decode($contenido, true) ?: $_REQUEST;

$accion = $datos['accion'] ?? '';
$token  = $datos['token'] ?? '';

// Verificación de sesión en el servidor antes de ejecutar cualquier acción
$usuario = Usuario::getUsuarioByToken($token);

if (!$usuario) {
    echo json_encode([
        'logged'  => false,
        'success' => false,
        'msg'     => 'Sesión expirada o no autorizada.'
    ]);
    exit;
}

$cliente = null;
if ($usuario->getRol() === 'cliente') {
    $cliente = Cliente::getClienteByUsuarioId($usuario->getId());
    if (!$cliente) {
        echo json_encode([
            'logged'  => true,
            'success' => false,
            'msg'     => 'No se encontró el perfil de cliente asociado a este usuario.'
        ]);
        exit;
    }
}

$arraySalida = [];

switch ($accion) {

    // Lista facturas: si es cliente se filtra por su cliente_id; si es oficina/admin ve todas
    case 'listar':
        try {
            if (!in_array($usuario->getRol(), ['cliente', 'oficina', 'administrador'], true)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'No tienes permiso para acceder al módulo de facturación.'
                ];
            } else {
                $filtros = [];

                if ($usuario->getRol() === 'cliente') {
                    $filtros['cliente_id'] = $cliente->getClienteId();
                }

                if (!empty($datos['estado_pago'])) {
                    $filtros['estado_pago'] = trim($datos['estado_pago']);
                }

                $listaFacturas = Factura::obtenerFacturas($filtros);
                $facturasSalida = [];

                foreach ($listaFacturas as $f) {
                    $detalle = Factura::obtenerDetalleFactura($f->getId());
                    if ($detalle) {
                        $facturasSalida[] = [
                            'id'             => $detalle['id'],
                            'numero_factura' => $detalle['numero_factura'],
                            'cita_id'        => $detalle['cita_id'],
                            'fecha'          => $detalle['fecha'],
                            'cliente_nombre' => $detalle['cliente_nombre'],
                            'cliente_dni'    => $detalle['cliente_dni'],
                            'vehiculo'       => $detalle['vehiculo'],
                            'matricula'      => $detalle['matricula'],
                            'motivo'         => $detalle['motivo'],
                            'subtotal'       => $detalle['subtotal'],
                            'iva'            => $detalle['iva'],
                            'cuota_iva'      => $detalle['cuota_iva'],
                            'total'          => $detalle['total'],
                            'estado_pago'    => $detalle['estado_pago']
                        ];
                    }
                }

                $arraySalida = [
                    'logged'  => true,
                    'success' => true,
                    'msg'     => 'Listado de facturas obtenido correctamente.',
                    'datos'   => $facturasSalida
                ];
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al listar facturas: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    // Devuelve citas completadas sin factura previa junto con el cálculo de importes (solo oficina/admin)
    case 'citas_pendientes_facturar':
        try {
            if (!in_array($usuario->getRol(), ['oficina', 'administrador'], true)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'No tienes permiso para consultar intervenciones pendientes de facturación.'
                ];
            } else {
                $conexion = Conexion::getInstancia()->getConexion();
                $sql = "SELECT c.id AS cita_id,
                               c.fecha_hora,
                               c.motivo,
                               c.horas_trabajo,
                               v.matricula,
                               v.marca,
                               v.modelo,
                               u_cli.nombre AS cliente_nombre,
                               cl.dni AS cliente_dni,
                               u_mec.nombre AS mecanico_nombre
                        FROM citas c
                        INNER JOIN vehiculos v ON c.vehiculo_id = v.id
                        INNER JOIN clientes cl ON v.cliente_id = cl.id
                        INNER JOIN usuarios u_cli ON cl.usuario_id = u_cli.id
                        LEFT JOIN mecanicos m ON c.mecanico_id = m.id
                        LEFT JOIN usuarios u_mec ON m.usuario_id = u_mec.id
                        LEFT JOIN facturas f ON f.cita_id = c.id
                        WHERE c.estado = 'completada'
                          AND f.id IS NULL
                        ORDER BY c.fecha_hora ASC";

                $stmt = $conexion->prepare($sql);
                $stmt->execute();
                $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);

                $pendientesSalida = [];
                foreach ($filas as $fila) {
                    $calculo = Factura::calcularImportesCita((int)$fila['cita_id']);
                    $pendientesSalida[] = [
                        'cita_id'           => (int)$fila['cita_id'],
                        'fecha_hora'        => $fila['fecha_hora'],
                        'cliente_nombre'    => $fila['cliente_nombre'],
                        'cliente_dni'       => $fila['cliente_dni'],
                        'vehiculo'          => $fila['marca'] . ' ' . $fila['modelo'],
                        'matricula'         => $fila['matricula'],
                        'mecanico_nombre'   => $fila['mecanico_nombre'] ?? 'Sin asignar',
                        'motivo'            => $fila['motivo'],
                        'horas_trabajo'     => $calculo['horas_trabajo'],
                        'importe_mano_obra' => $calculo['importe_mano_obra'],
                        'importe_recambios' => $calculo['importe_recambios'],
                        'subtotal'          => $calculo['subtotal'],
                        'iva'               => $calculo['iva'],
                        'cuota_iva'         => $calculo['cuota_iva'],
                        'total'             => $calculo['total']
                    ];
                }

                $arraySalida = [
                    'logged'  => true,
                    'success' => true,
                    'msg'     => 'Intervenciones pendientes de facturar obtenidas correctamente.',
                    'datos'   => $pendientesSalida
                ];
            }
        } catch (Exception $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error al obtener intervenciones pendientes de facturar: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    // Calcula el desglose de mano de obra, recambios e IVA antes de emitir (solo oficina/admin)
    case 'previsualizar':
        try {
            if (!in_array($usuario->getRol(), ['oficina', 'administrador'], true)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'No tienes permiso para previsualizar facturas.'
                ];
            } else {
                $citaId = isset($datos['cita_id']) ? (int)$datos['cita_id'] : 0;

                if ($citaId <= 0) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'Debes indicar el ID de la intervención.'
                    ];
                } else {
                    $calculo = Factura::calcularImportesCita($citaId);
                    $arraySalida = [
                        'logged'  => true,
                        'success' => true,
                        'msg'     => 'Cálculo de factura realizado correctamente.',
                        'datos'   => $calculo
                    ];
                }
            }
        } catch (Exception $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    // Emite y guarda la factura en BD validando reglas de negocio en Factura::generarDesdeCita
    case 'generar':
        try {
            if (!in_array($usuario->getRol(), ['oficina', 'administrador'], true)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'Solo el personal de oficina o administración puede emitir facturas.'
                ];
            } else {
                $citaId     = isset($datos['cita_id']) ? (int)$datos['cita_id'] : 0;
                $estadoPago = trim($datos['estado_pago'] ?? 'pendiente');

                if (!in_array($estadoPago, ['pendiente', 'pagado'], true)) {
                    $estadoPago = 'pendiente';
                }

                if ($citaId <= 0) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'Debes indicar una cita válida para generar la factura.'
                    ];
                } else {
                    $factura = Factura::generarDesdeCita($citaId, $estadoPago);
                    $detalle = Factura::obtenerDetalleFactura($factura->getId());

                    $arraySalida = [
                        'logged'  => true,
                        'success' => true,
                        'msg'     => 'Factura generada correctamente.',
                        'datos'   => $detalle
                    ];
                }
            }
        } catch (Exception $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    // Devuelve el detalle completo de una factura comprobando propiedad si es cliente
    case 'detalle':
        try {
            if (!in_array($usuario->getRol(), ['cliente', 'oficina', 'administrador'], true)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'No tienes permiso para consultar detalles de facturación.'
                ];
            } else {
                $facturaId = isset($datos['id']) ? (int)$datos['id'] : 0;

                if ($facturaId <= 0) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'Debes indicar el identificador de la factura.'
                    ];
                } else {
                    $detalle = Factura::obtenerDetalleFactura($facturaId);

                    if (!$detalle) {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => false,
                            'msg'     => 'La factura solicitada no existe.'
                        ];
                    } else if ($usuario->getRol() === 'cliente' && (int)$detalle['cliente_id'] !== (int)$cliente->getClienteId()) {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => false,
                            'msg'     => 'No tienes permiso para consultar una factura de otro cliente.'
                        ];
                    } else {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => true,
                            'msg'     => 'Detalle de factura obtenido correctamente.',
                            'datos'   => $detalle
                        ];
                    }
                }
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al obtener el detalle de la factura: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    // Cambia el estado de pago ('pendiente', 'pagado', 'anulado') desde oficina/administración
    case 'actualizar_estado':
        try {
            if (!in_array($usuario->getRol(), ['oficina', 'administrador'], true)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'Solo el personal de oficina o administración puede modificar el estado de pago.'
                ];
            } else {
                $facturaId   = isset($datos['id']) ? (int)$datos['id'] : 0;
                $nuevoEstado = trim($datos['estado_pago'] ?? '');

                if ($facturaId <= 0 || !in_array($nuevoEstado, ['pendiente', 'pagado', 'anulado'], true)) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'Debes indicar una factura y un estado de pago válido (pendiente, pagado o anulado).'
                    ];
                } else {
                    $factura = Factura::obtenerFacturaById($facturaId);

                    if (!$factura) {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => false,
                            'msg'     => 'La factura indicada no existe.'
                        ];
                    } else {
                        $factura->setEstadoPago($nuevoEstado);
                        $factura->modificarFactura();

                        $arraySalida = [
                            'logged'  => true,
                            'success' => true,
                            'msg'     => 'Estado de pago actualizado correctamente.'
                        ];
                    }
                }
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al actualizar el estado de la factura: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    default:
        echo json_encode([
            'logged'  => true,
            'success' => false,
            'msg'     => 'Acción no válida o no especificada.'
        ]);
        break;
}