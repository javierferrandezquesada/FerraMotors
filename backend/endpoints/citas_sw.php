<?php
/**
 * Servicio Web de Gestión de Citas - Endpoint citas_sw.php
 * 
 * Atiende las peticiones asíncronas (AJAX / fetch) para listar, consultar disponibilidad,
 * registrar y cancelar citas. Verifica siempre el token en el servidor y comprueba la
 * propiedad del vehículo cuando el usuario tiene rol 'cliente'.
 * 
 * @author Javier Ferrández Quesada
 * @version 1.1
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../config/Conexion.php';
require_once '../models/Usuario.php';
require_once '../models/Cliente.php';
require_once '../models/Vehiculo.php';
require_once '../models/Cita.php';

$contenido = file_get_contents('php://input');
$datos = json_decode($contenido, true) ?: $_REQUEST;

$accion = $datos['accion'] ?? '';
$token  = $datos['token'] ?? '';

// 1. Verificación obligatoria de sesión desde el backend
$usuario = Usuario::getUsuarioByToken($token);

if (!$usuario) {
    echo json_encode([
        'logged'  => false,
        'success' => false,
        'msg'     => 'Sesión expirada o no autorizada.'
    ]);
    exit;
}

// 2. Si es cliente, obtenemos su perfil real en el servidor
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

    case 'listar':
        try {
            $filtros = [];

            // Forzamos en el backend que un cliente solo vea las citas de sus vehículos
            if ($usuario->getRol() === 'cliente') {
                $filtros['cliente_id'] = $cliente->getClienteId();
            }

            if (!empty($datos['estado'])) {
                $filtros['estado'] = trim($datos['estado']);
            }

            $listaCitas = Cita::obtenerCitas($filtros);

            // Mapear los vehículos para mostrar matrícula y modelo junto a cada cita
            $filtrosVehiculos = ($usuario->getRol() === 'cliente')
                ? ['cliente_id' => $cliente->getClienteId()]
                : [];
            $listaVehiculos = Vehiculo::obtenerVehiculos($filtrosVehiculos);

            $mapaVehiculos = [];
            foreach ($listaVehiculos as $v) {
                $mapaVehiculos[$v->getId()] = [
                    'matricula' => $v->getMatricula(),
                    'marca'     => $v->getMarca(),
                    'modelo'    => $v->getModelo()
                ];
            }

            $citasSalida = [];
            foreach ($listaCitas as $c) {
                $vehiculoInfo = $mapaVehiculos[$c->getVehiculoId()] ?? null;
                $citasSalida[] = [
                    'id'            => $c->getId(),
                    'vehiculo_id'   => $c->getVehiculoId(),
                    'matricula'     => $vehiculoInfo ? $vehiculoInfo['matricula'] : 'N/D',
                    'vehiculo'      => $vehiculoInfo ? ($vehiculoInfo['marca'] . ' ' . $vehiculoInfo['modelo']) : 'Vehículo',
                    'mecanico_id'   => $c->getMecanicoId(),
                    'fecha_hora'    => $c->getFechaHora(),
                    'motivo'        => $c->getMotivo(),
                    'horas_trabajo' => $c->getHorasTrabajo(),
                    'estado'        => $c->getEstado()
                ];
            }

            $arraySalida = [
                'logged'  => true,
                'success' => true,
                'msg'     => 'Listado de citas obtenido correctamente.',
                'datos'   => $citasSalida
            ];
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al listar citas: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    case 'horas_ocupadas':
        try {
            $fecha = trim($datos['fecha'] ?? '');

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'Formato de fecha no válido (se esperaba YYYY-MM-DD).'
                ];
            } else {
                $horasOcupadas = Cita::obtenerHorasOcupadasPorFecha($fecha);

                $arraySalida = [
                    'logged'  => true,
                    'success' => true,
                    'msg'     => 'Horas ocupadas obtenidas correctamente.',
                    'datos'   => $horasOcupadas
                ];
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al consultar disponibilidad: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    case 'registrar':
        try {
            $vehiculoId = $datos['vehiculo_id'] ?? null;
            $fechaHora  = trim($datos['fecha_hora'] ?? '');
            $motivo     = trim($datos['motivo'] ?? '');

            if (empty($vehiculoId) || empty($fechaHora) || empty($motivo)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'Todos los campos (vehículo, fecha, hora y motivo) son obligatorios.'
                ];
            } else {
                $dt = DateTime::createFromFormat('Y-m-d H:i:s', $fechaHora);
                $fechaValida = $dt && $dt->format('Y-m-d H:i:s') === $fechaHora;

                if (!$fechaValida) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'El formato de fecha y hora no es válido.'
                    ];
                } else if (!in_array((int)$dt->format('i'), [0, 30], true) || (int)$dt->format('s') !== 0) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'Las citas solo pueden reservarse en intervalos de 30 minutos (:00 o :30).'
                    ];
                } else if ($dt <= new DateTime()) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'No puedes reservar una cita en una fecha u hora pasada.'
                    ];
                } else {
                    $vehiculo = Vehiculo::obtenerVehiculoById($vehiculoId);

                    if (!$vehiculo) {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => false,
                            'msg'     => 'El vehículo seleccionado no existe.'
                        ];
                    } else if ($usuario->getRol() === 'cliente' && $vehiculo->getClienteId() != $cliente->getClienteId()) {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => false,
                            'msg'     => 'No tienes permiso para pedir cita con un vehículo que no es tuyo.'
                        ];
                    } else if (Cita::existeSolapamiento($fechaHora, 30)) {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => false,
                            'msg'     => 'Ya existe una cita reservada en esa hora (margen mínimo de 30 minutos). Selecciona otra franja.'
                        ];
                    } else {
                        $nuevaCita = new Cita(null, $vehiculoId, null, $fechaHora, $motivo, 0.00, 'pendiente');
                        $nuevaCita->insertarCita();

                        $arraySalida = [
                            'logged'  => true,
                            'success' => true,
                            'msg'     => 'Cita registrada correctamente.'
                        ];
                    }
                }
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al registrar la cita: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    case 'cancelar':
        try {
            $idCita = $datos['id'] ?? null;

            if (empty($idCita)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'No se ha indicado la cita a cancelar.'
                ];
            } else {
                $filtros = ['id' => $idCita];
                if ($usuario->getRol() === 'cliente') {
                    $filtros['cliente_id'] = $cliente->getClienteId();
                }

                $citas = Cita::obtenerCitas($filtros);

                if (empty($citas)) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'La cita no existe o no tienes permiso para cancelarla.'
                    ];
                } else {
                    $cita = $citas[0];

                    if ($cita->getEstado() !== 'pendiente') {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => false,
                            'msg'     => 'Solo se pueden cancelar citas en estado pendiente.'
                        ];
                    } else {
                        $cita->setEstado('cancelada');
                        $cita->modificarCita();

                        $arraySalida = [
                            'logged'  => true,
                            'success' => true,
                            'msg'     => 'Cita cancelada correctamente.'
                        ];
                    }
                }
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al cancelar la cita: ' . $e->getMessage()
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