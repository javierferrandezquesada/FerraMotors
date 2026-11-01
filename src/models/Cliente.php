<?php

require_once 'conexion.php';

class Cliente {
    private $id;
    private $usuario_id;
    private $dni;

    // Constructor con parámetros opcionales para emular polimorfismo
    public function __construct($id = null, $usuario_id = null, $dni = null) {
        $this->id = $id;
        $this->usuario_id = $usuario_id;
        $this->dni = $dni;
    }

    


    // MÉTODOS CRUD


    /**
     * Devuelve un array asociativo con todos los clientes.
     */
    public static function obtenerClientes() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT c.*, u.nombre, u.email, u.telefono 
                FROM clientes c 
                INNER JOIN usuarios u ON c.usuario_id = u.id";
        $stmt = $conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Elimina un cliente filtrando por su clave primaria (id).
     */
    public static function borrarClienteByPk($id) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM clientes WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Inserta un nuevo cliente en la base de datos.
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
     * Actualiza los datos de un cliente existente.
     */
    public function modificarCliente() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "UPDATE clientes 
                SET usuario_id = :usuario_id, 
                    dni = :dni 
                WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':id'         => $this->id,
            ':usuario_id' => $this->usuario_id,
            ':dni'        => $this->dni
        ]);
    }
}