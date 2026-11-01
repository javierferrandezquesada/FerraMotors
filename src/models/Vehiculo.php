<?php

require_once 'conexion.php';

class Vehiculo {
    private $id;
    private $cliente_id;
    private $matricula;
    private $marca;
    private $modelo;
    private $anio;
    private $tipo;

    // Constructor con parámetros opcionales para emular polimorfismo
    public function __construct($id = null, $cliente_id = null, $matricula = null, $marca = null, $modelo = null, $anio = null, $tipo = null) {
        $this->id = $id;
        $this->cliente_id = $cliente_id;
        $this->matricula = $matricula;
        $this->marca = $marca;
        $this->modelo = $modelo;
        $this->anio = $anio;
        $this->tipo = $tipo;
    }



    // MÉTODOS CRUD

    /**
     * Devuelve un array asociativo con todos los vehículos registrados.
     */
    public static function obtenerVehiculos() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT * FROM vehiculos";
        $stmt = $conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Elimina un vehículo filtrando por su clave primaria (id).
     */
    public static function borrarVehiculoByPk($id) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM vehiculos WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Inserta un nuevo vehículo en la base de datos.
     */
    public function insertarVehiculo() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "INSERT INTO vehiculos (cliente_id, matricula, marca, modelo, anio, tipo) 
                VALUES (:cliente_id, :matricula, :marca, :modelo, :anio, :tipo)";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':cliente_id' => $this->cliente_id,
            ':matricula'  => $this->matricula,
            ':marca'      => $this->marca,
            ':modelo'     => $this->modelo,
            ':anio'       => $this->anio,
            ':tipo'       => $this->tipo
        ]);
    }

    /**
     * Actualiza los datos de un vehículo existente.
     */
    public function modificarVehiculo() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "UPDATE vehiculos 
                SET cliente_id = :cliente_id, 
                    matricula = :matricula, 
                    marca = :marca, 
                    modelo = :modelo, 
                    anio = :anio, 
                    tipo = :tipo 
                WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':id'         => $this->id,
            ':cliente_id' => $this->cliente_id,
            ':matricula'  => $this->matricula,
            ':marca'      => $this->marca,
            ':modelo'     => $this->modelo,
            ':anio'       => $this->anio,
            ':tipo'       => $this->tipo
        ]);
    }
}