<?php
/**
 * Servicio Web de Autenticación - Endpoint auth_sw.php
 * 
 * Atiende las peticiones asíncronas (AJAX / fetch) enviadas desde el frontend
 * para el inicio de sesión y registro de clientes.
 * 
 * @author Javier Ferrández Quesada
 * @version 1.0
 */

header('Content-Type: application/json; charset=utf-8');

require_once '../config/Conexion.php';
require_once '../models/Usuario.php';
require_once '../models/Cliente.php';

$contenido = file_get_contents('php://input');
$datos = json_decode($contenido, true) ?: $_REQUEST;

$accion = $datos['accion'] ?? $datos['action'] ?? '';
$arraySalida = [];

switch ($accion) {

    case 'login':
        try {
            $email = trim($datos['email'] ?? '');
            $contrasena = $datos['contrasena'] ?? '';

            if (empty($email) || empty($contrasena)) {
                $arraySalida = [
                    'success' => false,
                    'msg'     => 'Por favor, introduce el correo electrónico y la contraseña.'
                ];
            } else {
                $usuario = Usuario::buscarPorEmail($email);

                if (!$usuario || !password_verify($contrasena, $usuario['contrasena'])) {
                    $arraySalida = [
                        'success' => false,
                        'msg'     => 'Credenciales incorrectas.'
                    ];
                } else {
                    $arraySalida = [
                        'success' => true,
                        'msg'     => 'Inicio de sesión exitoso.',
                        'datos'   => [
                            'id'     => $usuario['id'],
                            'nombre' => $usuario['nombre'],
                            'email'  => $usuario['email'],
                            'rol'    => $usuario['rol']
                        ]
                    ];
                }
            }
        } catch (PDOException $e) {
            $arraySalida = [
                'success' => false,
                'msg'     => 'Error SQL: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    case 'registro':
        try {
            $nombre     = trim($datos['nombre'] ?? '');
            $email      = trim($datos['email'] ?? '');
            $telefono   = trim($datos['telefono'] ?? '');
            $dni        = trim($datos['dni'] ?? '');
            $contrasena = $datos['contrasena'] ?? '';

            if (empty($nombre) || empty($email) || empty($telefono) || empty($dni) || empty($contrasena)) {
                $arraySalida = [
                    'success' => false,
                    'msg'     => 'Todos los campos son obligatorios.'
                ];
            } else if (Usuario::buscarPorEmail($email) !== null) {
                $arraySalida = [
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

                $conexion->commit();

                $arraySalida = [
                    'success' => true,
                    'msg'     => 'Registro completado con éxito.',
                    'datos'   => [
                        'id'     => $idUsuarioInsertado,
                        'nombre' => $nombre,
                        'email'  => $email,
                        'rol'    => 'cliente'
                    ]
                ];
            }
        } catch (Exception $e) {
            if (isset($conexion) && $conexion->inTransaction()) {
                $conexion->rollBack();
            }
            $arraySalida = [
                'success' => false,
                'msg'     => 'Error al procesar el registro: ' . $e->getMessage()
            ];
        }
        echo json_encode($arraySalida);
        break;

    default:
        echo json_encode([
            'success' => false,
            'msg'     => 'Acción no válida o no especificada.'
        ]);
        break;
}