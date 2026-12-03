<?php
/**
 * Servicio Web de Gestión de Usuarios - Endpoint usuarios_sw.php
 *
 * Permite al administrador listar, crear y modificar usuarios y roles.
 *
 * @author Javier Ferrández Quesada
 * @version 1.4
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../config/Conexion.php';
require_once '../models/Usuario.php';
require_once '../models/Cliente.php';
require_once '../models/Mecanico.php';

$contenido = file_get_contents('php://input');
$datos = json_decode($contenido, true) ?: $_REQUEST;

$accion = $datos['accion'] ?? '';
$token  = $datos['token'] ?? '';

$usuarioActual = Usuario::getUsuarioByToken($token);
if (!$usuarioActual) {
    echo json_encode(['logged' => false, 'success' => false, 'msg' => 'Sesión no válida.']);
    exit;
}

// La gestión de usuarios y roles es exclusiva del administrador
if ($usuarioActual->getRol() !== 'administrador') {
    echo json_encode(['logged' => true, 'success' => false, 'msg' => 'Sin permiso para gestionar usuarios.']);
    exit;
}

$rolesPermitidos = ['cliente', 'oficina', 'mecanico', 'administrador'];

switch ($accion) {

    // Lista usuarios aplicando búsqueda opcional por nombre, email o rol
    case 'listar':
        try {
            $buscar = trim($datos['buscar'] ?? '');

            $porPagina = 5;
            $paginaActual = isset($datos['pagina']) ? (int)$datos['pagina'] : 1;
            if ($paginaActual < 1) {
                $paginaActual = 1;
            }
            $offset = ($paginaActual - 1) * $porPagina;

            $conexion = Conexion::getInstancia()->getConexion();
            $where = "WHERE TRUE";
            $params = [];

            if ($buscar !== '') {
                $where .= " AND (nombre LIKE :buscar OR email LIKE :buscar OR rol LIKE :buscar)";
                $params[':buscar'] = '%' . $buscar . '%';
            }

            $stmtCount = $conexion->prepare("SELECT COUNT(*) FROM usuarios $where");
            $stmtCount->execute($params);
            $totalRegistros = (int)$stmtCount->fetchColumn();
            $totalPaginas = ceil($totalRegistros / $porPagina);

            $sql = "SELECT id, nombre, email, telefono, rol
                    FROM usuarios
                    $where
                    ORDER BY id ASC
                    LIMIT :limit OFFSET :offset";
            $stmt = $conexion->prepare($sql);
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val);
            }
            $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            $salida = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                'logged'         => true,
                'success'        => true,
                'datos'          => $salida,
                'totalRegistros' => $totalRegistros,
                'totalPaginas'   => $totalPaginas,
                'paginaActual'   => $paginaActual
            ]);
        } catch (PDOException $e) {
            echo json_encode(['logged' => true, 'success' => false, 'msg' => 'Error SQL: ' . $e->getMessage()]);
        }
        break;
    // Devuelve los datos básicos de un usuario para la pantalla de edición
    case 'obtener':
        try {
            $idUsuario = isset($datos['id']) ? (int)$datos['id'] : 0;

            $conexion = Conexion::getInstancia()->getConexion();
            $stmt = $conexion->prepare("SELECT id, nombre, email, telefono, rol FROM usuarios WHERE id = :id");
            $stmt->execute([':id' => $idUsuario]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$fila) {
                echo json_encode(['logged' => true, 'success' => false, 'msg' => 'El usuario indicado no existe.']);
            } else {
                echo json_encode(['logged' => true, 'success' => true, 'datos' => $fila]);
            }
        } catch (PDOException $e) {
            echo json_encode(['logged' => true, 'success' => false, 'msg' => 'Error SQL: ' . $e->getMessage()]);
        }
        break;

    // Crea un usuario y su fila asociada en clientes o mecanicos dentro de una transacción
    case 'crear':
        try {
            $nombre       = trim($datos['nombre'] ?? '');
            $email        = trim($datos['email'] ?? '');
            $telefono     = trim($datos['telefono'] ?? '');
            $contrasena   = $datos['contrasena'] ?? '';
            $rol          = trim($datos['rol'] ?? 'cliente');
            $dni          = trim($datos['dni'] ?? '');
            $especialidad = trim($datos['especialidad'] ?? 'Mecánica General');

            if (empty($nombre) || empty($email) || empty($telefono) || empty($contrasena) || !in_array($rol, $rolesPermitidos, true)) {
                echo json_encode(['logged' => true, 'success' => false, 'msg' => 'Completa todos los campos y un rol válido.']);
                exit;
            }

            if (Usuario::buscarPorEmail($email) !== null) {
                echo json_encode(['logged' => true, 'success' => false, 'msg' => 'Ese email ya existe.']);
                exit;
            }

            $conexion = Conexion::getInstancia()->getConexion();
            $conexion->beginTransaction();

            $nuevo = new Usuario(null, $nombre, $email, $telefono, $contrasena, $rol);
            $nuevo->insertarUsuario();
            $nuevoId = (int)$conexion->lastInsertId();

            if ($rol === 'cliente') {
                $dniFinal = !empty($dni) ? $dni : ('SIN-DNI-' . $nuevoId);
                $cliente = new Cliente(null, $nuevoId, $dniFinal);
                $cliente->insertarCliente();
            } else if ($rol === 'mecanico') {
                $stmtMec = $conexion->prepare("INSERT INTO mecanicos (usuario_id, especialidad) VALUES (:uid, :esp)");
                $stmtMec->execute([':uid' => $nuevoId, ':esp' => $especialidad]);
            }

            $conexion->commit();
            echo json_encode(['logged' => true, 'success' => true, 'msg' => 'Usuario creado correctamente.']);
        } catch (Exception $e) {
            if (isset($conexion) && $conexion->inTransaction()) {
                $conexion->rollBack();
            }
            echo json_encode(['logged' => true, 'success' => false, 'msg' => 'Error al crear usuario: ' . $e->getMessage()]);
        }
        break;

    // Actualiza datos básicos y rol sincronizando las tablas secundarias
    case 'actualizar_rol':
        try {
            $idUsuario    = isset($datos['id']) ? (int)$datos['id'] : 0;
            $nombre       = trim($datos['nombre'] ?? '');
            $email        = trim($datos['email'] ?? '');
            $telefono     = trim($datos['telefono'] ?? '');
            $rol          = trim($datos['rol'] ?? '');
            $dni          = trim($datos['dni'] ?? '');
            $especialidad = trim($datos['especialidad'] ?? 'Mecánica General');

            if ($idUsuario <= 0 || empty($nombre) || empty($email) || empty($telefono) || !in_array($rol, $rolesPermitidos, true)) {
                echo json_encode(['logged' => true, 'success' => false, 'msg' => 'Datos inválidos para actualizar el usuario.']);
                exit;
            }

            $objUsuario = new Usuario($idUsuario, $nombre, $email, $telefono, null, $rol);
            $objUsuario->actualizarDatosYRol($rol, $dni, $especialidad);

            echo json_encode(['logged' => true, 'success' => true, 'msg' => 'Usuario y rol actualizados correctamente.']);
        } catch (Exception $e) {
            echo json_encode(['logged' => true, 'success' => false, 'msg' => 'Error al actualizar: ' . $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(['logged' => true, 'success' => false, 'msg' => 'Acción no válida.']);
        break;
}