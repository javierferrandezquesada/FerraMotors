<?php
/**
 * Servicio Web de Gestión de Vehículos - Endpoint vehiculos_sw.php
 *
 * Atiende las peticiones de listado paginado, registro y eliminación de vehículos
 * aplicando aislamiento por propietario cuando el usuario es cliente.
 *
 * @author Javier Ferrández Quesada
 * @version 1.2
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../config/Conexion.php';
require_once '../models/Usuario.php';
require_once '../models/Cliente.php';
require_once '../models/Vehiculo.php';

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

// El rol mecánico no gestiona vehículos
if (!in_array($usuario->getRol(), ['cliente', 'oficina', 'administrador'], true)) {
    echo json_encode([
        'logged'  => true,
        'success' => false,
        'msg'     => 'No tienes permiso para gestionar vehículos.'
    ]);
    exit;
}

$arraySalida = [];

switch ($accion) {

    // Lista usuarios aplicando búsqueda opcional y paginación cada 5 registros
    // Lista vehículos aplicando búsqueda opcional y paginación cada 5 registros
    case 'listar':
        try {
            $buscar = trim($datos['buscar'] ?? '');
            $matricula = trim($datos['matricula'] ?? '');

            $porPagina = 5;
            $paginaActual = isset($datos['pagina']) ? (int)$datos['pagina'] : 1;
            if ($paginaActual < 1) {
                $paginaActual = 1;
            }
            $offset = ($paginaActual - 1) * $porPagina;

            $conexion = Conexion::getInstancia()->getConexion();
            $where = "WHERE TRUE";
            $params = [];

            if ($usuario->getRol() === 'cliente') {
                $where .= " AND v.cliente_id = :cliente_id";
                $params[':cliente_id'] = $cliente->getClienteId();
            }

            if ($matricula !== '') {
                $where .= " AND v.matricula LIKE :matricula";
                $params[':matricula'] = '%' . $matricula . '%';
            }

            if ($buscar !== '') {
                $where .= " AND (v.matricula LIKE :buscar OR v.marca LIKE :buscar OR v.modelo LIKE :buscar OR u.nombre LIKE :buscar)";
                $params[':buscar'] = '%' . $buscar . '%';
            }

            $sqlCount = "SELECT COUNT(*)
                         FROM vehiculos v
                         LEFT JOIN clientes cl ON v.cliente_id = cl.id
                         LEFT JOIN usuarios u ON cl.usuario_id = u.id
                         $where";
            $stmtCount = $conexion->prepare($sqlCount);
            $stmtCount->execute($params);
            $totalRegistros = (int)$stmtCount->fetchColumn();
            $totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));

            if ($paginaActual > $totalPaginas) {
                $paginaActual = $totalPaginas;
                $offset = ($paginaActual - 1) * $porPagina;
            }

            $sql = "SELECT v.id, v.cliente_id, v.matricula, v.marca, v.modelo, v.anio, v.tipo
                    FROM vehiculos v
                    LEFT JOIN clientes cl ON v.cliente_id = cl.id
                    LEFT JOIN usuarios u ON cl.usuario_id = u.id
                    $where
                    ORDER BY v.id DESC";

            // Solo se pagina si el front envía 'pagina' (panel de oficina)
            if (isset($datos['pagina'])) {
                $sql .= " LIMIT :limit OFFSET :offset";
            }

            $stmt = $conexion->prepare($sql);
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val);
            }
            if (isset($datos['pagina'])) {
                $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            }
            $stmt->execute();

            $filas = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $vehiculosSalida = [];

            foreach ($filas as $fila) {
                $v = new Vehiculo(
                    $fila['id'],
                    $fila['cliente_id'],
                    $fila['matricula'],
                    $fila['marca'],
                    $fila['modelo'],
                    $fila['anio'],
                    $fila['tipo']
                );
                $propietario = $v->getCliente();

                $vehiculosSalida[] = [
                    'id'          => $v->getId(),
                    'cliente_id'  => $v->getClienteId(),
                    'matricula'   => $v->getMatricula(),
                    'marca'       => $v->getMarca(),
                    'modelo'      => $v->getModelo(),
                    'anio'        => $v->getAnio(),
                    'tipo'        => $v->getTipo(),
                    'propietario' => $propietario ? $propietario->getNombre() : 'Sin asignar'
                ];
            }

            echo json_encode([
                'logged'         => true,
                'success'        => true,
                'datos'          => $vehiculosSalida,
                'totalRegistros' => $totalRegistros,
                'totalPaginas'   => $totalPaginas,
                'paginaActual'   => $paginaActual
            ]);
        } catch (PDOException $e) {
            echo json_encode([
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al listar vehículos: ' . $e->getMessage()
            ]);
        }
        break;
        
    // Registra un vehículo comprobando matrícula única y asignando propietario según rol
    case 'registrar':
        try {
            $matricula = strtoupper(trim($datos['matricula'] ?? ''));
            $marca     = trim($datos['marca'] ?? '');
            $modelo    = trim($datos['modelo'] ?? '');
            $anio      = trim($datos['anio'] ?? '');
            $tipo      = trim($datos['tipo'] ?? '');

            $clienteId = ($usuario->getRol() === 'cliente')
                ? $cliente->getClienteId()
                : ($datos['cliente_id'] ?? null);

            if (empty($clienteId) || empty($matricula) || empty($marca) || empty($modelo) || empty($anio) || empty($tipo)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'Todos los campos del vehículo son obligatorios.'
                ];
            } else if (Vehiculo::buscarPorMatricula($matricula) !== null) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'Ya existe un vehículo registrado con la matrícula ' . $matricula . '.'
                ];
            } else {
                $nuevoVehiculo = new Vehiculo(null, $clienteId, $matricula, $marca, $modelo, $anio, $tipo);
                $nuevoVehiculo->insertarVehiculo();

                $arraySalida = [
                    'logged'  => true,
                    'success' => true,
                    'msg'     => 'Vehículo registrado correctamente.'
                ];
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al registrar el vehículo: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    // Elimina un vehículo comprobando que pertenezca al cliente si no es personal interno
    case 'eliminar':
        try {
            $idVehiculo = $datos['id'] ?? null;

            if (empty($idVehiculo)) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'No se ha indicado el vehículo a eliminar.'
                ];
            } else {
                $vehiculo = Vehiculo::obtenerVehiculoById($idVehiculo);

                if (!$vehiculo) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'El vehículo indicado no existe.'
                    ];
                } else if ($usuario->getRol() === 'cliente' && $vehiculo->getClienteId() != $cliente->getClienteId()) {
                    $arraySalida = [
                        'logged'  => true,
                        'success' => false,
                        'msg'     => 'No tienes permiso para eliminar este vehículo.'
                    ];
                } else {
                    Vehiculo::borrarVehiculoByPk($idVehiculo);
                    $arraySalida = [
                        'logged'  => true,
                        'success' => true,
                        'msg'     => 'Vehículo eliminado correctamente.'
                    ];
                }
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al eliminar el vehículo: ' . $e->getMessage()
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