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

    // Lista vehículos aplicando búsqueda opcional y paginación cada 5 registros.
    // El servicio web solo prepara los filtros: las consultas están en la clase Vehiculo.
    case 'listar':
        try {
            // 1. Filtros que se pasan a la clase
            $filtros = [
                'buscar' => trim($datos['buscar'] ?? '')
            ];
            if ($usuario->getRol() === 'cliente') {
                $filtros['cliente_id'] = $cliente->getClienteId();
            }

            // 2. Paginación: total de registros y número de páginas
            $porPagina = 5;
            $totalRegistros = Vehiculo::contarVehiculos($filtros);
            $totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));

            $paginaActual = isset($datos['pagina']) ? (int)$datos['pagina'] : 1;
            if ($paginaActual < 1) {
                $paginaActual = 1;
            }
            if ($paginaActual > $totalPaginas) {
                $paginaActual = $totalPaginas;
            }

            // 3. Solo se pagina si el JS envía 'pagina' (oficina). Página 0 = todos (lista del cliente)
            $paginaConsulta = isset($datos['pagina']) ? $paginaActual : 0;
            $listaVehiculos = Vehiculo::obtenerVehiculos($filtros, $paginaConsulta, $porPagina);

            // 4. De objetos Vehiculo a arrays para el JSON
            $vehiculosSalida = [];
            foreach ($listaVehiculos as $v) {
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