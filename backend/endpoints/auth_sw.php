<?php
/**
 * Servicio Web de Autenticación - Endpoint auth_sw.php
 *
 * Atiende las peticiones de inicio de sesión, registro de clientes,
 * comprobación de token y cierre de sesión.
 *
 * @author Javier Ferrández Quesada
 * @version 2.1
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../config/Conexion.php';
require_once '../models/Usuario.php';
require_once '../models/Cliente.php';
require_once '../models/Mecanico.php';

$contenido = file_get_contents('php://input');
$datos = json_decode($contenido, true) ?: $_REQUEST;

$accion = $datos['accion'] ?? $datos['action'] ?? '';
$arraySalida = [];

switch ($accion) {

    // Verifica email y contraseña con password_verify y genera un nuevo token de sesión
    case 'login':
        try {
            $email = trim($datos['email'] ?? '');
            $contrasena = $datos['contrasena'] ?? '';

            if (empty($email) || empty($contrasena)) {
                $arraySalida = [
                    'logged'  => false,
                    'success' => false,
                    'msg'     => 'Por favor, introduce el correo electrónico y la contraseña.'
                ];
            } else {
                $usuario = Usuario::buscarPorEmail($email);

                if (!$usuario || !password_verify($contrasena, $usuario->getContrasena())) {
                    $arraySalida = [
                        'logged'  => false,
                        'success' => false,
                        'msg'     => 'Credenciales incorrectas.'
                    ];
                } else {
                    $token = Usuario::generarYGuardarToken($usuario->getId());
                    $dni = null;

                    if ($usuario->getRol() === 'cliente') {
                        $cliente = Cliente::getClienteByUsuarioId($usuario->getId());
                        $dni = $cliente ? $cliente->getDni() : null;
                    }

                    $arraySalida = [
                        'logged'  => true,
                        'success' => true,
                        'msg'     => 'Inicio de sesión exitoso.',
                        'datos'   => [
                            'token'    => $token,
                            'nombre'   => $usuario->getNombre(),
                            'email'    => $usuario->getEmail(),
                            'telefono' => $usuario->getTelefono(),
                            'rol'      => $usuario->getRol(),
                            'dni'      => $dni
                        ]
                    ];
                }
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => false,
                'success' => false,
                'msg'     => 'Error SQL: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    // Crea usuario + perfil de cliente + token dentro de una transacción
    case 'registro':
        try {
            $nombre     = trim($datos['nombre'] ?? '');
            $email      = trim($datos['email'] ?? '');
            $telefono   = trim($datos['telefono'] ?? '');
            $dni        = trim($datos['dni'] ?? '');
            $contrasena = $datos['contrasena'] ?? '';

            if (empty($nombre) || empty($email) || empty($telefono) || empty($dni) || empty($contrasena)) {
                $arraySalida = [
                    'logged'  => false,
                    'success' => false,
                    'msg'     => 'Todos los campos son obligatorios.'
                ];
            } else if (Usuario::buscarPorEmail($email) !== null) {
                $arraySalida = [
                    'logged'  => false,
                    'success' => false,
                    'msg'     => 'El correo electrónico ya se encuentra registrado.'
                ];
            } else {
                $conexion = Conexion::getInstancia()->getConexion();
                $conexion->beginTransaction();

                $nuevoUsuario = new Usuario(null, $nombre, $email, $telefono, $contrasena, 'cliente');
                $nuevoUsuario->insertarUsuario();

                $idUsuarioInsertado = $conexion->lastInsertId();
                $nuevoCliente = new Cliente(null, $idUsuarioInsertado, $dni);
                $nuevoCliente->insertarCliente();

                $token = Usuario::generarYGuardarToken($idUsuarioInsertado);

                $conexion->commit();

                $arraySalida = [
                    'logged'  => true,
                    'success' => true,
                    'msg'     => 'Registro completado con éxito.',
                    'datos'   => [
                        'token'    => $token,
                        'nombre'   => $nombre,
                        'email'    => $email,
                        'telefono' => $telefono,
                        'rol'      => 'cliente',
                        'dni'      => $dni
                    ]
                ];
            }
        } catch (Exception $e) {
            if (isset($conexion) && $conexion->inTransaction()) {
                $conexion->rollBack();
            }
            $arraySalida = [
                'logged'  => false,
                'success' => false,
                'msg'     => 'Error al procesar el registro: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    // Comprueba si el token es válido y devuelve los datos del usuario y su rol
    case 'verificarToken':
        try {
            $token = $datos['token'] ?? '';
            $usuario = Usuario::getUsuarioByToken($token);

            if (!$usuario) {
                $arraySalida = [
                    'logged'  => false,
                    'success' => false,
                    'msg'     => 'Sesión expirada o token no válido.'
                ];
            } else {
                $dni = null;
                $clienteId = null;
                $mecanicoId = null;
                $especialidad = null;

                if ($usuario->getRol() === 'cliente') {
                    $cliente = Cliente::getClienteByUsuarioId($usuario->getId());
                    if ($cliente) {
                        $dni = $cliente->getDni();
                        $clienteId = $cliente->getClienteId();
                    }
                } else if ($usuario->getRol() === 'mecanico') {
                    $mecanico = Mecanico::getMecanicoByUsuarioId($usuario->getId());
                    if ($mecanico) {
                        $mecanicoId = $mecanico->getId();
                        $especialidad = $mecanico->getEspecialidad();
                    }
                }

                $arraySalida = [
                    'logged'  => true,
                    'success' => true,
                    'msg'     => 'Sesión válida.',
                    'datos'   => [
                        'id'           => $usuario->getId(),
                        'cliente_id'   => $clienteId,
                        'mecanico_id'  => $mecanicoId,
                        'especialidad' => $especialidad,
                        'nombre'       => $usuario->getNombre(),
                        'email'        => $usuario->getEmail(),
                        'telefono'     => $usuario->getTelefono(),
                        'rol'          => $usuario->getRol(),
                        'dni'          => $dni
                    ]
                ];
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => false,
                'success' => false,
                'msg'     => 'Error SQL: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    // Borra el token en BD para cerrar la sesión
    case 'logout':
        try {
            $token = $datos['token'] ?? '';
            if (!empty($token)) {
                Usuario::cerrarSesionByToken($token);
            }
            $arraySalida = [
                'logged'  => false,
                'success' => true,
                'msg'     => 'Sesión cerrada correctamente.'
            ];
        } catch (PDOException $e) {
            $arraySalida = [
                'logged'  => false,
                'success' => false,
                'msg'     => 'Error SQL: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    // Actualiza nombre y teléfono del usuario autenticado y, si es cliente, su DNI
    case 'actualizar_perfil':
        try {
            $token    = $datos['token'] ?? '';
            $usuario  = Usuario::getUsuarioByToken($token);
            $nombre   = trim($datos['nombre'] ?? '');
            $telefono = trim($datos['telefono'] ?? '');
            $dni      = strtoupper(trim($datos['dni'] ?? ''));

            if (!$usuario) {
                $arraySalida = [
                    'logged'  => false,
                    'success' => false,
                    'msg'     => 'Sesión expirada o token no válido.'
                ];
            } else if (empty($nombre) || empty($telefono) || ($usuario->getRol() === 'cliente' && empty($dni))) {
                $arraySalida = [
                    'logged'  => true,
                    'success' => false,
                    'msg'     => 'Todos los campos son obligatorios.'
                ];
            } else {
                // Se recupera el usuario completo para conservar su contraseña cifrada y su rol al modificarlo
                $usuarioActual = Usuario::buscarPorEmail($usuario->getEmail());

                $conexion = Conexion::getInstancia()->getConexion();
                $conexion->beginTransaction();

                $usuarioModificado = new Usuario(
                    $usuarioActual->getId(),
                    $nombre,
                    $usuarioActual->getEmail(),
                    $telefono,
                    $usuarioActual->getContrasena(),
                    $usuarioActual->getRol()
                );
                $usuarioModificado->modificarUsuario();

                if ($usuario->getRol() === 'cliente') {
                    $cliente = Cliente::getClienteByUsuarioId($usuario->getId());
                    if ($cliente) {
                        $clienteModificado = new Cliente($cliente->getClienteId(), $usuario->getId(), $dni);
                        $clienteModificado->modificarCliente();
                    }
                }

                $conexion->commit();

                $arraySalida = [
                    'logged'  => true,
                    'success' => true,
                    'msg'     => 'Datos personales actualizados correctamente.'
                ];
            }
        } catch (PDOException $e) {
            if (isset($conexion) && $conexion->inTransaction()) {
                $conexion->rollBack();
            }

            // 23000 = violación de restricción UNIQUE (DNI ya registrado por otro cliente)
            $mensaje = ($e->getCode() == 23000)
                ? 'El DNI indicado ya está registrado por otro cliente.'
                : 'Error SQL: ' . $e->getMessage();

            $arraySalida = [
                'logged'  => true,
                'success' => false,
                'msg'     => $mensaje
            ];
        }
        echo json_encode($arraySalida);
        break;

    default:
        echo json_encode([
            'logged'  => false,
            'success' => false,
            'msg'     => 'Acción no válida o no especificada.'
        ]);
        break;
}