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

    // Lista usuarios con búsqueda opcional por nombre, email o rol y paginación cada 5 registros.
    // El servicio web solo prepara los filtros: las consultas están en la clase Usuario.
    case 'listar':
        try {
            // 1. Filtros que se pasan a la clase
            $filtros = [
                'buscar' => trim($datos['buscar'] ?? '')
            ];

            // 2. Paginación: total de registros y número de páginas
            $porPagina = 5;
            $totalRegistros = Usuario::contarUsuarios($filtros);
            $totalPaginas = max(1, (int)ceil($totalRegistros / $porPagina));

            $paginaActual = isset($datos['pagina']) ? (int)$datos['pagina'] : 1;
            if ($paginaActual < 1) {
                $paginaActual = 1;
            }
            if ($paginaActual > $totalPaginas) {
                $paginaActual = $totalPaginas;
            }

            // 3. Los usuarios de la página pedida
            $listaUsuarios = Usuario::obtenerUsuarios($filtros, $paginaActual, $porPagina);

            // 4. De objetos Usuario a arrays para el JSON
            $salida = [];
            foreach ($listaUsuarios as $u) {
                $salida[] = [
                    'id'       => $u->getId(),
                    'nombre'   => $u->getNombre(),
                    'email'    => $u->getEmail(),
                    'telefono' => $u->getTelefono(),
                    'rol'      => $u->getRol()
                ];
            }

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
            $usuarioEditar = Usuario::obtenerUsuarioById($idUsuario);

            if (!$usuarioEditar) {
                echo json_encode(['logged' => true, 'success' => false, 'msg' => 'El usuario indicado no existe.']);
            } else {
                echo json_encode([
                    'logged'  => true,
                    'success' => true,
                    'datos'   => [
                        'id'       => $usuarioEditar->getId(),
                        'nombre'   => $usuarioEditar->getNombre(),
                        'email'    => $usuarioEditar->getEmail(),
                        'telefono' => $usuarioEditar->getTelefono(),
                        'rol'      => $usuarioEditar->getRol()
                    ]
                ]);
            }
        } catch (PDOException $e) {
            echo json_encode(['logged' => true, 'success' => false, 'msg' => 'Error SQL: ' . $e->getMessage()]);
        }
        break;

    // Crea un usuario y su fila asociada en clientes o mecanicos (la transacción está en la clase Usuario)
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

            $nuevo = new Usuario(null, $nombre, $email, $telefono, $contrasena, $rol);
            $nuevo->insertarUsuarioConPerfil($dni, $especialidad);

            echo json_encode(['logged' => true, 'success' => true, 'msg' => 'Usuario creado correctamente.']);
        } catch (Exception $e) {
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