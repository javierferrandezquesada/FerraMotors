<?php
/**
 * Clase Cliente - Modelo de entidad para la gestión de la tabla 'clientes'
 * 
 * Hereda de la clase Usuario para reutilizar datos de cuenta e integrar la clave específica DNI.
 * 
 * @author Javier Ferrández Quesada
 * @version 2.0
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
     * Obtiene el identificador primario en la tabla 'clientes'.
     *
     * @return int|null ID del cliente.
     */
    public function getClienteId() {
        return $this->cliente_id;
    }

    /**
     * Obtiene el DNI / NIF del cliente.
     *
     * @return string|null DNI del cliente.
     */
    public function getDni() {
        return $this->dni;
    }

    /**
     * Busca y devuelve una instancia de Cliente a partir del ID del usuario autenticado.
     *
     * @param int $usuarioId ID en la tabla 'usuarios'.
     * @return Cliente|null Instancia completa de Cliente o null si no existe perfil asociado.
     * @throws PDOException Si ocurre un error en la consulta SQL.
     */
    public static function getClienteByUsuarioId($usuarioId): ?Cliente {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT c.id AS cliente_id, c.usuario_id, c.dni, u.nombre, u.email, u.telefono 
                FROM clientes c 
                INNER JOIN usuarios u ON c.usuario_id = u.id 
                WHERE c.usuario_id = :usuario_id 
                LIMIT 1";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':usuario_id' => $usuarioId]);
        $fila = $stmt->fetch(PDO::FETCH_OBJ);

        if (!$fila) {
            return null;
        }

        return new Cliente(
            $fila->cliente_id,
            $fila->usuario_id,
            $fila->dni,
            $fila->nombre,
            $fila->email,
            $fila->telefono
        );
    }

    /**
     * Devuelve un listado de objetos Cliente con su información de usuario asociada (mediante JOIN).
     *
     * @return Cliente[] Array de instancias de Cliente.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerClientes(): array {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT c.id AS cliente_id, c.dni, u.id AS usuario_id, u.nombre, u.email, u.telefono 
                FROM clientes c 
                INNER JOIN usuarios u ON c.usuario_id = u.id 
                WHERE TRUE";
        $stmt = $conexion->prepare($sql);
        $stmt->execute();

        $clientes = [];
        while ($fila = $stmt->fetch(PDO::FETCH_OBJ)) {
            $clientes[] = new Cliente(
                $fila->cliente_id,
                $fila->usuario_id,
                $fila->dni,
                $fila->nombre,
                $fila->email,
                $fila->telefono
            );
        }
        return $clientes;
    }

    /**
     * Elimina un cliente de la base de datos filtrando por su clave primaria.
     *
     * @param int $id ID del cliente a eliminar.
     * @return bool True si se eliminó correctamente, false en caso contrario.
     * @throws PDOException Si falla la ejecución de la sentencia.
     */
    public static function borrarClienteByPk($id): bool {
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
    public function insertarCliente(): bool {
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
    public function modificarCliente(): bool {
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