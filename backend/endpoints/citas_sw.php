<?php
/**
 * Servicio Web de Gestión de Citas - Endpoint citas_sw.php
 * 
 * Atiende las peticiones asíncronas (AJAX / fetch) para listar, consultar disponibilidad,
 * registrar, gestionar desde oficina, actualizar hoja de trabajo del mecánico y cancelar citas.
 * Verifica siempre el token en el servidor y controla los permisos según el rol.
 * 
 * @author Javier Ferrández Quesada
 * @version 1.3
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../config/Conexion.php';
require_once '../models/Usuario.php';
require_once '../models/Cliente.php';
require_once '../models/Mecanico.php';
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

// 2. Obtener perfil específico según el rol en el servidor
$cliente = null;
$mecanico = null;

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
} else if ($usuario->getRol() === 'mecanico') {
    $mecanico = Mecanico::getMecanicoByUsuarioId($usuario->getId());
    if (!$mecanico) {
        echo json_encode([
            'logged'  => true,
            'success' => false,
            'msg'     => 'No se encontró el perfil de mecánico asociado a este usuario.'
        ]);
        exit;
    }
}

$arraySalida = [];

switch ($accion) {

    case 'listar':
        try {
            $filtros = [];

            // Forzamos en el backend el aislamiento de datos por rol
            if ($usuario->getRol() === 'cliente') {
                $filtros['cliente_id'] = $cliente->getClienteId();
            } else if ($usuario->getRol() === 'mecanico') {
                $filtros['mecanico_id'] = $mecanico->getId();
            }

            if (!empty($datos['estado'])) {
                $filtros['estado'] = trim($datos['estado']);
            }

            $listaCitas = Cita::obtenerCitas($filtros);

            // Mapear los vehículos para mostrar matrícula, modelo, año y tipo
            $filtrosVehiculos = ($usuario->getRol() === 'cliente')
                ? ['cliente_id' => $cliente->getClienteId()]
                : [];
            $listaVehiculos = Vehiculo::obtenerVehiculos($filtrosVehiculos);

            $mapaVehiculos = [];
            foreach ($listaVehiculos as $v) {
                $mapaVehiculos[$v->getId()] = [
                    'matricula' => $v->getMatricula(),
                    'marca'     => $v->getMarca(),
                    'modelo'    => $v->getModelo(),
                    'anio'      => $v->getAnio(),
                    'tipo'      => $v->getTipo()
                ];
            }

            // Mapear propietarios (nombre, teléfono y DNI del cliente asociado a cada vehículo)
            $conexion = Conexion::getInstancia()->getConexion();
            $sqlClientes = "SELECT v.id AS vehiculo_id, u.nombre AS cliente_nombre, u.telefono AS cliente_telefono, cl.dni AS cliente_dni
                            FROM vehiculos v
                            INNER JOIN clientes cl ON v.cliente_id = cl.id
                            INNER JOIN usuarios u ON cl.usuario_id = u.id";
            $stmtClientes = $conexion->prepare($sqlClientes);
            $stmtClientes->execute();
            $mapaClientes = [];
            while ($filaCl = $stmtClientes->fetch(PDO::FETCH_OBJ)) {
                $mapaClientes[$filaCl->vehiculo_id] = [
                    'nombre'   => $filaCl->cliente_nombre,
                    'telefono' => $filaCl->cliente_telefono,
                    'dni'      => $filaCl->cliente_dni
                ];
            }

            // Mapear mecánicos para mostrar el responsable asignado
            $listaMecanicos = Mecanico::obtenerMecanicos();
            $mapaMecanicos = [];
            foreach ($listaMecanicos as $m) {
                $mapaMecanicos[$m->getId()] = [
                    'nombre'       => $m->getNombre(),
                    'especialidad' => $m->getEspecialidad()
                ];
            }

            $citasSalida = [];
            foreach ($listaCitas as $c) {
                $vehiculoInfo = $mapaVehiculos[$c->getVehiculoId()] ?? null;
                $clienteInfo  = $mapaClientes[$c->getVehiculoId()] ?? null;
                $mecanicoInfo = $c->getMecanicoId() ? ($mapaMecanicos[$c->getMecanicoId()] ?? null) : null;

                $citasSalida[] = [
                    'id'                    => $c->getId(),
                    'vehiculo_id'           => $c->getVehiculoId(),
                    'matricula'             => $vehiculoInfo ? $vehiculoInfo['matricula'] : 'N/D',
                    'vehiculo'              => $vehiculoInfo ? ($vehiculoInfo['marca'] . ' ' . $vehiculoInfo['modelo']) : 'Vehículo',
                    'vehiculo_anio'         => $vehiculoInfo ? $vehiculoInfo['anio'] : '-',
                    'vehiculo_tipo'         => $vehiculoInfo ? $vehiculoInfo['tipo'] : '-',
                    'cliente_nombre'        => $clienteInfo ? $clienteInfo['nombre'] : 'N/D',
                    'cliente_telefono'      => $clienteInfo ? $clienteInfo['telefono'] : '-',
                    'cliente_dni'           => $clienteInfo ? $clienteInfo['dni'] : '-',
                    'mecanico_id'           => $c->getMecanicoId(),
                    'mecanico_nombre'       => $mecanicoInfo ? $mecanicoInfo['nombre'] : null,
                    'mecanico_especialidad' => $mecanicoInfo ? $mecanicoInfo['especialidad'] : null,
                    'fecha_hora'            => $c->getFechaHora(),
                    'motivo'                => $c->getMotivo(),
                    'horas_trabajo'         => $c->getHorasTrabajo(),
                    'estado'                => $c->getEstado()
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

    case 'listar_mecanicos':
        try {
            if (!in_array($usuario->getRol(), ['oficina', 'administrador'], true)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'No tienes permiso para consultar el listado de mecánicos.'
                ];
            } else {
                $listaMecanicos = Mecanico::obtenerMecanicos();
                $mecanicosSalida = [];

                foreach ($listaMecanicos as $m) {
                    $mecanicosSalida[] = [
                        'id'           => $m->getId(),
                        'usuario_id'   => $m->getUsuarioId(),
                        'nombre'       => $m->getNombre(),
                        'especialidad' => $m->getEspecialidad(),
                        'telefono'     => $m->getTelefono()
                    ];
                }

                $arraySalida = [
                    'logged'  => true,
                    'success' => true,
                    'msg'     => 'Listado de mecánicos obtenido correctamente.',
                    'datos'   => $mecanicosSalida
                ];
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al listar mecánicos: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    case 'horas_ocupadas':
        try {
            $fecha     = trim($datos['fecha'] ?? '');
            $excluirId = !empty($datos['excluir_id']) ? (int)$datos['excluir_id'] : null;

            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'Formato de fecha no válido (se esperaba YYYY-MM-DD).'
                ];
            } else {
                $horasOcupadas = Cita::obtenerHorasOcupadasPorFecha($fecha, $excluirId);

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

    case 'gestionar':
        try {
            if (!in_array($usuario->getRol(), ['oficina', 'administrador'], true)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'No tienes permiso para gestionar citas del taller.'
                ];
            } else {
                $idCita     = $datos['id'] ?? null;
                $estado     = trim($datos['estado'] ?? '');
                $mecanicoId = !empty($datos['mecanico_id']) ? (int)$datos['mecanico_id'] : null;
                $fechaHora  = trim($datos['fecha_hora'] ?? '');

                $estadosPermitidos = ['pendiente', 'en_proceso', 'completada', 'cancelada'];

                if (empty($idCita) || !in_array($estado, $estadosPermitidos, true)) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'Debes indicar una cita y un estado válido.'
                    ];
                } else {
                    $citas = Cita::obtenerCitas(['id' => $idCita]);

                    if (empty($citas)) {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => false,
                            'msg'     => 'La cita indicada no existe.'
                        ];
                    } else {
                        $cita = $citas[0];
                        $fechaDefinitiva = !empty($fechaHora) ? $fechaHora : $cita->getFechaHora();

                        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $fechaDefinitiva);
                        $fechaValida = $dt && $dt->format('Y-m-d H:i:s') === $fechaDefinitiva;

                        if (!$fechaValida) {
                            $arraySalida = [
                                'logged'  => true,
                                'success' => false,
                                'msg'     => 'El formato de la fecha y hora definitiva no es válido.'
                            ];
                        } else if (!in_array((int)$dt->format('i'), [0, 30], true) || (int)$dt->format('s') !== 0) {
                            $arraySalida = [
                                'logged'  => true,
                                'success' => false,
                                'msg'     => 'La hora definitiva debe ajustarse a intervalos de 30 minutos (:00 o :30).'
                            ];
                        } else if ($estado !== 'cancelada' && Cita::existeSolapamiento($fechaDefinitiva, 30, $cita->getId())) {
                            $arraySalida = [
                                'logged'  => true,
                                'success' => false,
                                'msg'     => 'Existe otra cita activa en esa franja horaria (margen mínimo de 30 minutos).'
                            ];
                        } else if ($estado === 'en_proceso' && empty($mecanicoId)) {
                            $arraySalida = [
                                'logged'  => true,
                                'success' => false,
                                'msg'     => 'Debes asignar un mecánico responsable antes de pasar la cita a "En Proceso".'
                            ];
                        } else if (!empty($mecanicoId) && Mecanico::getMecanicoById($mecanicoId) === null) {
                            $arraySalida = [
                                'logged'  => true,
                                'success' => false,
                                'msg'     => 'El mecánico seleccionado no existe.'
                            ];
                        } else {
                            $cita->setEstado($estado);
                            $cita->setMecanicoId($mecanicoId);
                            $cita->setFechaHora($fechaDefinitiva);
                            $cita->modificarCita();

                            $arraySalida = [
                                'logged'  => true,
                                'success' => true,
                                'msg'     => 'Cita actualizada correctamente.'
                            ];
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al gestionar la cita: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    case 'actualizar_estado_mecanico':
        try {
            if ($usuario->getRol() !== 'mecanico') {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'Acción reservada para el personal mecánico.'
                ];
            } else {
                $idCita      = $datos['id'] ?? null;
                $nuevoEstado = trim($datos['estado'] ?? '');

                if (empty($idCita) || !in_array($nuevoEstado, ['en_proceso', 'completada'], true)) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'Indica una intervención y un estado válido (En Proceso o Completada).'
                    ];
                } else {
                    // Comprobamos en el backend que la cita pertenezca al mecánico autenticado
                    $citas = Cita::obtenerCitas([
                        'id'          => $idCita,
                        'mecanico_id' => $mecanico->getId()
                    ]);

                    if (empty($citas)) {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => false,
                            'msg'     => 'La intervención no existe o no está asignada a tu hoja de trabajo.'
                        ];
                    } else {
                        $cita = $citas[0];

                        if ($cita->getEstado() === 'cancelada') {
                            $arraySalida = [
                                'logged'  => true,
                                'success' => false,
                                'msg'     => 'No se puede modificar una cita cancelada.'
                            ];
                        } else {
                            $cita->setEstado($nuevoEstado);
                            $cita->modificarCita();

                            $arraySalida = [
                                'logged'  => true,
                                'success' => true,
                                'msg'     => 'Estado de la reparación actualizado correctamente.'
                            ];
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al actualizar el estado de la reparación: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    case 'imputar_horas':
        try {
            if ($usuario->getRol() !== 'mecanico') {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'Acción reservada para el personal mecánico.'
                ];
            } else {
                $idCita = $datos['id'] ?? null;
                $horas  = $datos['horas_trabajo'] ?? null;

                if (empty($idCita) || !is_numeric($horas) || (float)$horas < 0 || (float)$horas > 999) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'Introduce un número de horas válido (mayor o igual a 0).'
                    ];
                } else {
                    $citas = Cita::obtenerCitas([
                        'id'          => $idCita,
                        'mecanico_id' => $mecanico->getId()
                    ]);

                    if (empty($citas)) {
                        $arraySalida = [
                            'logged'  => true,
                            'success' => false,
                            'msg'     => 'La intervención no existe o no está asignada a tu hoja de trabajo.'
                        ];
                    } else {
                        $cita = $citas[0];

                        if ($cita->getEstado() === 'cancelada') {
                            $arraySalida = [
                                'logged'  => true,
                                'success' => false,
                                'msg'     => 'No se pueden imputar horas en una cita cancelada.'
                            ];
                        } else {
                            $cita->setHorasTrabajo(round((float)$horas, 2));
                            $cita->modificarCita();

                            $arraySalida = [
                                'logged'  => true,
                                'success' => true,
                                'msg'     => 'Horas de trabajo imputadas correctamente.'
                            ];
                        }
                    }
                }
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al imputar horas de trabajo: ' . $e->getMessage()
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