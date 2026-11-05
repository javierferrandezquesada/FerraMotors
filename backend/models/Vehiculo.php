<?php
/**
 * Clase Vehiculo - Modelo de entidad para la gestión de la tabla 'vehiculos'
 * 
 * Administra el inventario y propiedad de los vehículos registrados por los clientes del taller.
 * 
 * @author Javier Ferrández Quesada
 * @version 1.2
 */

require_once '../config/Conexion.php';

class Vehiculo {
    private $id;
    private $cliente_id;
    private $matricula;
    private $marca;
    private $modelo;
    private $anio;
    private $tipo;

    /**
     * Constructor de la clase Vehiculo.
     * Permite la instanciación flexible con parámetros opcionales.
     *
     * @param int|null $id ID del vehículo
     * @param int|null $cliente_id ID del cliente propietario
     * @param string|null $matricula Matrícula
     * @param string|null $marca Marca
     * @param string|null $modelo Modelo
     * @param int|null $anio Año
     * @param string|null $tipo Tipo de vehículo
     */
    public function __construct($id = null, $cliente_id = null, $matricula = null, $marca = null, $modelo = null, $anio = null, $tipo = null) {
        $this->id = $id;
        $this->cliente_id = $cliente_id;
        $this->matricula = $matricula;
        $this->marca = $marca;
        $this->modelo = $modelo;
        $this->anio = $anio;
        $this->tipo = $tipo;
    }

    /**
     * Devuelve un array asociativo con todos los vehículos registrados en la base de datos.
     *
     * @return array Listado completo de vehículos.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerVehiculos() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT * FROM vehiculos";
        $stmt = $conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Elimina un vehículo de la base de datos filtrando por su clave primaria.
     *
     * @param int $id ID del vehículo a eliminar.
     * @return bool True si se eliminó correctamente, false en caso contrario.
     * @throws PDOException Si falla la ejecución de la sentencia.
     */
    public static function borrarVehiculoByPk($id) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM vehiculos WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Inserta un nuevo vehículo asociado a un cliente en la base de datos.
     *
     * @return bool True si la inserción fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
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
     *
     * @return bool True si la modificación fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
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