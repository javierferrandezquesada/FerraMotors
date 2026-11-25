<?php
/**
 * Servicio Web de Gestión de Vehículos - Endpoint vehiculos_sw.php
 * 
 * Atiende las peticiones asíncronas (AJAX / fetch) para listar, registrar y eliminar
 * vehículos. Verifica siempre el token en el servidor y fuerza el filtrado por
 * propietario cuando el usuario tiene rol 'cliente'.
 * 
 * @author Javier Ferrández Quesada
 * @version 1.0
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

// 2. Si es cliente, obtenemos su perfil real en el servidor (ignorando datos del front)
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
            $buscar = trim($datos['buscar'] ?? '');
            $matricula = trim($datos['matricula'] ?? '');
            $porPagina = isset($datos['por_pagina']) ? max(1, (int)$datos['por_pagina']) : 6;
            $paginaActual = isset($datos['pagina']) ? max(1, (int)$datos['pagina']) : 1;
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

            $sql = "SELECT v.id, v.cliente_id, v.matricula, v.marca, v.modelo, v.anio, v.tipo, u.nombre AS propietario
                    FROM vehiculos v
                    LEFT JOIN clientes cl ON v.cliente_id = cl.id
                    LEFT JOIN usuarios u ON cl.usuario_id = u.id
                    $where
                    ORDER BY v.id DESC
                    LIMIT :limit OFFSET :offset";

            $stmt = $conexion->prepare($sql);
            foreach ($params as $clave => $valor) {
                $stmt->bindValue($clave, $valor);
            }
            $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $vehiculosSalida = [];
            while ($fila = $stmt->fetch(PDO::FETCH_OBJ)) {
                $objVehiculo = new Vehiculo(
                    $fila->id,
                    $fila->cliente_id,
                    $fila->matricula,
                    $fila->marca,
                    $fila->modelo,
                    $fila->anio,
                    $fila->tipo
                );

                $vehiculosSalida[] = [
                    'id'          => $objVehiculo->getId(),
                    'cliente_id'  => $objVehiculo->getClienteId(),
                    'matricula'   => $objVehiculo->getMatricula(),
                    'marca'       => $objVehiculo->getMarca(),
                    'modelo'      => $objVehiculo->getModelo(),
                    'anio'        => $objVehiculo->getAnio(),
                    'tipo'        => $objVehiculo->getTipo(),
                    'propietario' => $fila->propietario ?? 'Sin asignar'
                ];
            }

            echo json_encode([
                'logged'          => true,
                'success'         => true,
                'msg'             => 'Listado de vehículos obtenido correctamente.',
                'datos'           => $vehiculosSalida,
                'totalRegistros'  => $totalRegistros,
                'totalPaginas'    => $totalPaginas,
                'paginaActual'    => $paginaActual
            ]);
        } catch (PDOException $e) {
            echo json_encode([
                'logged'  => true,
                'success' => false,
                'msg'     => 'Error SQL al listar vehículos: ' . $e->getMessage()
            ]);
        }
        break;
    case 'registrar':
        try {
            $matricula = strtoupper(trim($datos['matricula'] ?? ''));
            $marca     = trim($datos['marca'] ?? '');
            $modelo    = trim($datos['modelo'] ?? '');
            $anio      = trim($datos['anio'] ?? '');
            $tipo      = trim($datos['tipo'] ?? '');

            // Si es cliente, el propietario es obligatoriamente su cliente_id del token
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
                    // Comprobación de propiedad: un cliente no puede borrar el coche de otro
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