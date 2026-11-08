<?php
/**
 * Clase Usuario - Modelo de entidad para la gestión de la tabla 'usuarios'
 * 
 * Permite realizar operaciones CRUD e interactúa con la base de datos 
 * mediante PDO utilizando el patrón Singleton. Integra la gestión de tokens (auth_key).
 * 
 * @author Javier Ferrández Quesada
 * @version 1.4
 */

require_once '../config/Conexion.php';

class Usuario {
    protected $id;
    protected $nombre;
    protected $email;
    protected $telefono;
    protected $contrasena;
    protected $rol;

    /**
     * Constructor de la clase Usuario.
     * Permite la instanciación flexible emulando polimorfismo mediante parámetros opcionales.
     *
     * @param int|null $id ID del usuario
     * @param string|null $nombre Nombre del usuario
     * @param string|null $email Email de acceso
     * @param string|null $telefono Teléfono
     * @param string|null $contrasena Contraseña (en texto plano antes de insertar)
     * @param string|null $rol Rol asignado
     */
    public function __construct($id = null, $nombre = null, $email = null, $telefono = null, $contrasena = null, $rol = 'cliente') {
        $this->id = $id;
        $this->nombre = $nombre;
        $this->email = $email;
        $this->telefono = $telefono;
        $this->contrasena = $contrasena;
        $this->rol = $rol;
    }

    /**
     * Devuelve un array asociativo con todos los usuarios registrados en la base de datos.
     *
     * @return array Listado completo de usuarios.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerUsuarios() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT id, nombre, email, telefono, rol, creado_en FROM usuarios";
        $stmt = $conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Busca un usuario en la base de datos a partir de su correo electrónico.
     *
     * @param string $email Correo electrónico a consultar.
     * @return array|null Array asociativo con los datos del usuario o null si no existe.
     * @throws PDOException Si ocurre un error en la consulta.
     */
    public static function buscarPorEmail($email) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT * FROM usuarios WHERE email = :email LIMIT 1";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':email' => $email]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        return $resultado ?: null;
    }

    /**
     * Valida un token de sesión (auth_key) comprobando su existencia y fecha de caducidad.
     *
     * @param string $token Token auth_key a verificar.
     * @return array|null Datos del usuario autenticado o null si el token no es válido o ha expirado.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function verificarToken($token) {
        if (empty($token)) {
            return null;
        }

        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT u.id, u.nombre, u.email, u.telefono, u.rol, c.dni, c.id AS cliente_id 
                FROM usuarios u 
                LEFT JOIN clientes c ON u.id = c.usuario_id 
                WHERE u.auth_key = :token 
                  AND (u.auth_key_expiracion IS NULL OR u.auth_key_expiracion > NOW()) 
                LIMIT 1";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':token' => $token]);
        $resultado = $stmt->fetch(PDO::FETCH_ASSOC);
        return $resultado ?: null;
    }

    /**
     * Genera un hash de token único (auth_key) con caducidad de 24 horas y lo almacena en la BD.
     *
     * @param int $idUsuario ID del usuario en la base de datos.
     * @return string Token único generado.
     * @throws PDOException Si falla la actualización en la base de datos.
     */
    public static function generarYGuardarToken($idUsuario) {
        $conexion = Conexion::getInstancia()->getConexion();
        $token = bin2hex(random_bytes(32));
        $expiracion = date('Y-m-d H:i:s', strtotime('+24 hours'));

        $sql = "UPDATE usuarios 
                SET auth_key = :token, 
                    auth_key_expiracion = :expiracion 
                WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([
            ':token'      => $token,
            ':expiracion' => $expiracion,
            ':id'         => $idUsuario
        ]);

        return $token;
    }

    /**
     * Invalida el token auth_key de la base de datos para realizar la salida del sistema (Logout).
     *
     * @param string $token Token de sesión a eliminar.
     * @return bool True si se invalidó correctamente, false en caso contrario.
     * @throws PDOException Si ocurre un error en la ejecución SQL.
     */
    public static function cerrarSesionByToken($token) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "UPDATE usuarios SET auth_key = NULL, auth_key_expiracion = NULL WHERE auth_key = :token";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':token' => $token]);
    }

    /**
     * Elimina un usuario de la base de datos filtrando por su clave primaria.
     *
     * @param int $id ID del usuario a eliminar.
     * @return bool True si se eliminó correctamente, false en caso contrario.
     * @throws PDOException Si falla la ejecución de la sentencia.
     */
    public static function borrarUsuarioByPk($id) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM usuarios WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Inserta un nuevo usuario en la base de datos.
     * Cifra automáticamente la contraseña utilizando el algoritmo Bcrypt (`password_hash`).
     *
     * @return bool True si la inserción fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function insertarUsuario() {
        $conexion = Conexion::getInstancia()->getConexion();

        $passHash = password_hash($this->contrasena, PASSWORD_BCRYPT);

        $sql = "INSERT INTO usuarios (nombre, email, telefono, contrasena, rol) 
                VALUES (:nombre, :email, :telefono, :contrasena, :rol)";

        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':nombre'     => $this->nombre,
            ':email'      => $this->email,
            ':telefono'   => $this->telefono,
            ':contrasena' => $passHash,
            ':rol'        => $this->rol
        ]);
    }

    /**
     * Actualiza los datos de un usuario existente en la base de datos.
     *
     * @return bool True si la modificación fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function modificarUsuario() {
        $conexion = Conexion::getInstancia()->getConexion();

        $sql = "UPDATE usuarios 
                SET nombre = :nombre, 
                    email = :email, 
                    telefono = :telefono, 
                    contrasena = :contrasena, 
                    rol = :rol 
                WHERE id = :id";

        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':id'         => $this->id,
            ':nombre'     => $this->nombre,
            ':email'      => $this->email,
            ':telefono'   => $this->telefono,
            ':contrasena' => $this->contrasena,
            ':rol'        => $this->rol
        ]);
    }
}