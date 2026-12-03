<?php
/**
 * Servicio Web de Gestión de Citas - Endpoint citas_sw.php
 *
 * Atiende las operaciones de listado, consulta de horas ocupadas, alta,
 * gestión en oficina, actualización de estado/horas por mecánico y cancelación.
 *
 * @author Javier Ferrández Quesada
 * @version 2.0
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

    // Lista citas filtradas según rol (cliente: las suyas; mecánico: las asignadas; oficina/admin: todas)
    // Lista citas filtradas según rol con paginación en PHP cada 5 registros
    case 'listar':
        try {
            $conexion = Conexion::getInstancia()->getConexion();$where = "WHERE TRUE";
            $params = [];

            if ($usuario->getRol() === 'cliente') {$where .= " AND v.cliente_id = :cliente_id";
                $params[':cliente_id'] =$cliente->getClienteId();
            } else if ($usuario->getRol() === 'mecanico') {$where .= " AND c.mecanico_id = :mecanico_id";
                $params[':mecanico_id'] =$mecanico->getId();
            }

            if (!empty($datos['estado'])) {$where .= " AND c.estado = :estado";
                $params[':estado'] = trim($datos['estado']);
            }

            $sqlCount = "SELECT COUNT(*)
                         FROM citas c
                         LEFT JOIN vehiculos v ON c.vehiculo_id = v.id
                         $where";
            $stmtCount = $conexion->prepare($sqlCount);
            $stmtCount->execute($params);
            $totalRegistros = (int)$stmtCount->fetchColumn();

            $porPagina = 5;
            $paginaActual = isset($datos['pagina']) ? (int)$datos['pagina'] : 1;
            if ($paginaActual < 1) {
                $paginaActual = 1; }$totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));
            if ($paginaActual >$totalPaginas) {
                $paginaActual =$totalPaginas;
            }
            $offset = ($paginaActual - 1) *$porPagina;

            $sql = "SELECT c.id, c.vehiculo_id, c.mecanico_id, c.fecha_hora, c.motivo, c.horas_trabajo, c.estado
                    FROM citas c
                    LEFT JOIN vehiculos v ON c.vehiculo_id = v.id
                    $where
                    ORDER BY c.fecha_hora DESC";

            if (isset($datos['pagina'])) {$sql .= " LIMIT :limit OFFSET :offset";
            }

            $stmt = $conexion->prepare($sql);
            foreach ($params as$key => $val) {$stmt->bindValue($key,$val);
            }
            if (isset($datos['pagina'])) {
                $stmt->bindValue(':limit',$porPagina, PDO::PARAM_INT);
                $stmt->bindValue(':offset',$offset, PDO::PARAM_INT);
            }
            $stmt->execute();

            $listaCitas = [];
            while ($fila =$stmt->fetch(PDO::FETCH_OBJ)) {
                $listaCitas[] = new Cita($fila->id,
                    $fila->vehiculo_id,$fila->mecanico_id,
                    $fila->fecha_hora,$fila->motivo,
                    $fila->horas_trabajo,$fila->estado
                );
            }

            $filtrosVehiculos = ($usuario->getRol() === 'cliente')
                ? ['cliente_id' => $cliente->getClienteId()]
                : [];
            $listaVehiculos = Vehiculo::obtenerVehiculos($filtrosVehiculos);

            $mapaVehiculos = [];
            foreach ($listaVehiculos as$v) {
                $mapaVehiculos[$v->getId()] = [
                    'matricula' => $v->getMatricula(),
                    'marca'     => $v->getMarca(),
                    'modelo'    => $v->getModelo(),
                    'anio'      => $v->getAnio(),
                    'tipo'      => $v->getTipo()
                ];
            }

            $listaClientes = Cliente::obtenerClientes();$clientesPorId = [];
            foreach ($listaClientes as$cl) {
                $clientesPorId[$cl->getClienteId()] = [
                    'nombre'   => $cl->getNombre(),
                    'telefono' => $cl->getTelefono(),
                    'dni'      => $cl->getDni()
                ];
            }

            $mapaClientes = [];
            foreach ($listaVehiculos as$v) {
                $mapaClientes[$v->getId()] = $clientesPorId[$v->getClienteId()] ?? null;
            }

            $listaMecanicos = Mecanico::obtenerMecanicos();$mapaMecanicos = [];
            foreach ($listaMecanicos as$m) {
                $mapaMecanicos[$m->getId()] = [
                    'nombre'       => $m->getNombre(),
                    'especialidad' => $m->getEspecialidad()
                ];
            }

            $citasSalida = [];
            foreach ($listaCitas as $c) {$vehiculoInfo = $mapaVehiculos[$c->getVehiculoId()] ?? null;
                $clienteInfo  = $mapaClientes[$c->getVehiculoId()] ?? null;
                $mecanicoInfo =$c->getMecanicoId() ? ($mapaMecanicos[$c->getMecanicoId()] ?? null) : null;

                $citasSalida[] = [
                    'id'                    => $c->getId(),
                    'vehiculo_id'           => $c->getVehiculoId(),
                    'matricula'             => $vehiculoInfo ? $vehiculoInfo['matricula'] : 'N/D',
                    'vehiculo'              => $vehiculoInfo ? ($vehiculoInfo['marca'] . ' ' .$vehiculoInfo['modelo']) : 'Vehículo',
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
                'logged'         => true,
                'success'        => true,
                'msg'            => 'Listado de citas obtenido correctamente.',
                'datos'          => $citasSalida,
                'totalRegistros' => $totalRegistros,
                'totalPaginas'   => $totalPaginas,
                'paginaActual'   => $paginaActual
            ];
        } catch (PDOException $e) {$arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al listar citas: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;
        
    // Devuelve los mecánicos disponibles para asignar citas (solo oficina/administrador)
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

    // Devuelve una cita concreta con su cliente, vehículo y mecánico (solo oficina/administrador)
    case 'obtener':
        try {
            $idCita = isset($datos['id']) ? (int)$datos['id'] : 0;

            if (!in_array($usuario->getRol(), ['oficina', 'administrador'], true)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'No tienes permiso para consultar esta cita.'
                ];
            } else if ($idCita <= 0) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'Debes indicar el identificador de la cita.'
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
                    $vehiculo = $cita->getVehiculo();
                    $clienteCita = $vehiculo?->getCliente();

                    $arraySalida = [
                        'logged'  => true,
                        'success' => true,
                        'msg'     => 'Cita obtenida correctamente.',
                        'datos'   => [
                            'id'             => $cita->getId(),
                            'fecha_hora'     => $cita->getFechaHora(),
                            'motivo'         => $cita->getMotivo(),
                            'estado'         => $cita->getEstado(),
                            'mecanico_id'    => $cita->getMecanicoId(),
                            'cliente_nombre' => $clienteCita?->getNombre() ?? 'N/D',
                            'cliente_dni'    => $clienteCita?->getDni() ?? '-',
                            'vehiculo'       => $vehiculo ? ($vehiculo->getMarca() . ' ' . $vehiculo->getModelo()) : 'Vehículo',
                            'matricula'      => $vehiculo?->getMatricula() ?? '-'
                        ]
                    ];
                }
            }
        } catch (Exception $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error al obtener la cita: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    // Consulta horas ya ocupadas en una fecha para bloquear franjas en el front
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

    // Registra una cita validando tramos de 30 min, fecha futura, propiedad del coche y solapamiento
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

    // Permite a oficina/administración cambiar estado, fecha/hora y mecánico asignado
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

    // Permite al mecánico pasar su intervención asignada a 'en_proceso' o 'completada'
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

    // Guarda las horas imputadas por el mecánico en una intervención asignada a él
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

    // Cancela una cita pendiente (si es cliente, verifica que sea suya)
    case 'cancelar':
        try {
            $idCita = $datos['id'] ?? null;

            if (!in_array($usuario->getRol(), ['cliente', 'oficina', 'administrador'], true)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'No tienes permiso para cancelar citas.'
                ];
            } else if (empty($idCita)) {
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