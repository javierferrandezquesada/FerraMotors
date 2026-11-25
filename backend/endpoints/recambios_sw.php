<?php
/**
 * Servicio Web de Gestión de Recambios - Endpoint recambios_sw.php
 *
 * Permite consultar el catálogo de recambios, listar los materiales de una cita
 * y asignar o retirar piezas en una intervención.
 *
 * @author Javier Ferrández Quesada
 * @version 1.4
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../config/Conexion.php';
require_once '../models/Usuario.php';
require_once '../models/Cliente.php';
require_once '../models/Mecanico.php';
require_once '../models/Cita.php';
require_once '../models/Recambio.php';

$contenido = file_get_contents('php://input');
$datos = json_decode($contenido, true) ?: $_REQUEST;

$accion = $datos['accion'] ?? '';
$token  = $datos['token'] ?? '';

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
$mecanico = null;

if ($usuario->getRol() === 'cliente') {
    $cliente = Cliente::getClienteByUsuarioId($usuario->getId());
    if (!$cliente) {
        echo json_encode([
            'logged'  => true,
            'success' => false,
            'msg'     => 'No se encontró el perfil de cliente asociado.'
        ]);
        exit;
    }
} else if ($usuario->getRol() === 'mecanico') {
    $mecanico = Mecanico::getMecanicoByUsuarioId($usuario->getId());
    if (!$mecanico) {
        echo json_encode([
            'logged'  => true,
            'success' => false,
            'msg'     => 'No se encontró el perfil de mecánico asociado.'
        ]);
        exit;
    }
}

$arraySalida = [];

switch ($accion) {

    // Lista el catálogo de piezas (mecanico, oficina o administrador)
    case 'listar':
        try {
            if (!in_array($usuario->getRol(), ['mecanico', 'oficina', 'administrador'], true)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'No tienes permiso para consultar el catálogo de recambios.'
                ];
            } else {
                $listaRecambios = Recambio::obtenerRecambios();
                $recambiosSalida = [];

                foreach ($listaRecambios as $r) {
                    $recambiosSalida[] = [
                        'id'          => $r->getId(),
                        'codigo'      => $r->getCodigo(),
                        'nombre'      => $r->getNombre(),
                        'descripcion' => $r->getDescripcion(),
                        'precio'      => (float)$r->getPrecio(),
                        'stock'       => (int)$r->getStock()
                    ];
                }

                $arraySalida = [
                    'logged'  => true,
                    'success' => true,
                    'msg'     => 'Catálogo de recambios obtenido correctamente.',
                    'datos'   => $recambiosSalida
                ];
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al listar recambios: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    // Lista los recambios consumidos en una cita comprobando acceso según rol
    case 'listar_cita':
        try {
            $citaId = $datos['cita_id'] ?? null;

            if (empty($citaId)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'Debes indicar el ID de la cita.'
                ];
            } else {
                $filtros = ['id' => $citaId];
                if ($usuario->getRol() === 'cliente') {
                    $filtros['cliente_id'] = $cliente->getClienteId();
                } else if ($usuario->getRol() === 'mecanico') {
                    $filtros['mecanico_id'] = $mecanico->getId();
                }

                $citas = Cita::obtenerCitas($filtros);

                if (empty($citas)) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'La cita no existe o no tienes permiso para consultarla.'
                    ];
                } else {
                    $materiales = Cita::obtenerRecambiosCita($citaId);
                    $arraySalida = [
                        'logged'  => true,
                        'success' => true,
                        'msg'     => 'Materiales de la intervención obtenidos correctamente.',
                        'datos'   => $materiales
                    ];
                }
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al obtener materiales de la cita: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    // Asigna una cantidad de recambio a una cita del mecánico y descuenta stock
    case 'asignar':
        try {
            if ($usuario->getRol() !== 'mecanico') {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'Solo el personal mecánico puede imputar materiales en una reparación.'
                ];
            } else {
                $citaId     = $datos['cita_id'] ?? null;
                $recambioId = $datos['recambio_id'] ?? null;
                $cantidad   = isset($datos['cantidad']) ? (int)$datos['cantidad'] : 0;

                if (empty($citaId) || empty($recambioId) || $cantidad <= 0) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'Selecciona un recambio válido y una cantidad mayor que 0.'
                    ];
                } else {
                    $citas = Cita::obtenerCitas([
                        'id'          => $citaId,
                        'mecanico_id' => $mecanico->getId()
                    ]);

                    if (empty($citas)) {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => false,
                            'msg'     => 'La intervención no existe o no está asignada a tu hoja de trabajo.'
                        ];
                    } else if ($citas[0]->getEstado() === 'cancelada') {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => false,
                            'msg'     => 'No se pueden añadir materiales a una cita cancelada.'
                        ];
                    } else {
                        Cita::asignarRecambioCita($citaId, $recambioId, $cantidad);

                        $arraySalida = [
                            'logged'  => true,
                            'success' => true,
                            'msg'     => 'Material añadido y stock actualizado correctamente.'
                        ];
                    }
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

    // Retira un material de la cita del mecánico y devuelve unidades al stock
    case 'eliminar':
        try {
            if ($usuario->getRol() !== 'mecanico') {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'Solo el personal mecánico puede retirar materiales de una reparación.'
                ];
            } else {
                $idRegistro = $datos['id'] ?? null;
                $citaId     = $datos['cita_id'] ?? null;

                if (empty($idRegistro) || empty($citaId)) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'Faltan parámetros para retirar el material.'
                    ];
                } else {
                    $citas = Cita::obtenerCitas([
                        'id'          => $citaId,
                        'mecanico_id' => $mecanico->getId()
                    ]);

                    if (empty($citas)) {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => false,
                            'msg'     => 'La intervención no existe o no está asignada a tu hoja de trabajo.'
                        ];
                    } else if ($citas[0]->getEstado() === 'cancelada') {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => false,
                            'msg'     => 'No se pueden modificar materiales en una cita cancelada.'
                        ];
                    } else {
                        Cita::eliminarRecambioCita($idRegistro, $citaId);

                        $arraySalida = [
                            'logged'  => true,
                            'success' => true,
                            'msg'     => 'Material retirado y stock repuesto en el inventario.'
                        ];
                    }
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

    default:
        echo json_encode([
            'logged'  => true,
            'success' => false,
            'msg'     => 'Acción no válida o no especificada.'
        ]);
        break;
}