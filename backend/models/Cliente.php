<?php
/**
 * Clase Cliente - Modelo de entidad para la gestión de la tabla 'clientes'
 * 
 * Hereda de la clase Usuario para reutilizar datos de cuenta e integrar la clave específica DNI.
 * 
 * @author Javier Ferrández Quesada
 * @version 1.3
 */

require_once '../config/Conexion.php';
require_once 'Usuario.php';

class Cliente extends Usuario {
    private $cliente_id;
    private $usuario_id;
    private $dni;

    /**
     * Constructor de la clase Cliente.
     * Invoca el constructor padre (`parent::__construct`) para inicializar los datos de Usuario.
     *
     * @param int|null $cliente_id ID del cliente
     * @param int|null $usuario_id ID del usuario asociado
     * @param string|null $dni DNI del cliente
     * @param string|null $nombre Nombre completo
     * @param string|null $email Correo electrónico
     * @param string|null $telefono Teléfono
     * @param string|null $contrasena Contraseña en texto plano
     */
    public function __construct($cliente_id = null, $usuario_id = null, $dni = null, $nombre = null, $email = null, $telefono = null, $contrasena = null) {
        parent::__construct($usuario_id, $nombre, $email, $telefono, $contrasena, 'cliente');
        $this->cliente_id = $cliente_id;
        $this->usuario_id = $usuario_id;
        $this->dni = $dni;
    }

    /**
     * Devuelve un array asociativo con todos los clientes y su información de usuario asociada (mediante JOIN).
     *
     * @return array Listado combinado de clientes y usuarios.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerClientes() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT c.id AS cliente_id, c.dni, u.id AS usuario_id, u.nombre, u.email, u.telefono, u.rol 
                FROM clientes c 
                INNER JOIN usuarios u ON c.usuario_id = u.id";
        $stmt = $conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Elimina un cliente de la base de datos filtrando por su clave primaria.
     *
     * @param int $id ID del cliente a eliminar.
     * @return bool True si se eliminó correctamente, false en caso contrario.
     * @throws PDOException Si falla la ejecución de la sentencia.
     */
    public static function borrarClienteByPk($id) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM clientes WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Inserta un nuevo perfil de cliente en la base de datos vinculado a su usuario.
     *
     * @return bool True si la inserción fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function insertarCliente() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "INSERT INTO clientes (usuario_id, dni) 
                VALUES (:usuario_id, :dni)";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':usuario_id' => $this->usuario_id,
            ':dni'        => $this->dni
        ]);
    }

    /**
     * Actualiza los datos del cliente existente en la base de datos.
     *
     * @return bool True si la modificación fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function modificarCliente() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "UPDATE clientes 
                SET usuario_id = :usuario_id, 
                    dni = :dni 
                WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':id'         => $this->cliente_id,
            ':usuario_id' => $this->usuario_id,
            ':dni'        => $this->dni
        ]);
    }
}