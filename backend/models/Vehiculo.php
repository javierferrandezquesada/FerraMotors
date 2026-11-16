<?php
/**
 * Clase Vehiculo - Modelo de entidad para la gestión de la tabla 'vehiculos'
 * 
 * Administra el inventario y propiedad de los vehículos registrados por los clientes del taller.
 * Utiliza consultas preparadas con PDO y el patrón WHERE TRUE para filtrado dinámico.
 * 
 * @author Javier Ferrández Quesada
 * @version 2.0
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
     * Obtiene el ID del vehículo.
     *
     * @return int|null ID del vehículo.
     */
    public function getId() {
        return $this->id;
    }

    /**
     * Obtiene el ID del cliente propietario del vehículo.
     *
     * @return int|null ID del cliente.
     */
    public function getClienteId() {
        return $this->cliente_id;
    }

    /**
     * Obtiene la matrícula del vehículo.
     *
     * @return string|null Matrícula.
     */
    public function getMatricula() {
        return $this->matricula;
    }

    /**
     * Obtiene la marca del vehículo.
     *
     * @return string|null Marca.
     */
    public function getMarca() {
        return $this->marca;
    }

    /**
     * Obtiene el modelo del vehículo.
     *
     * @return string|null Modelo.
     */
    public function getModelo() {
        return $this->modelo;
    }

    /**
     * Obtiene el año de matriculación del vehículo.
     *
     * @return int|null Año del vehículo.
     */
    public function getAnio() {
        return $this->anio;
    }

    /**
     * Obtiene el tipo de vehículo (Turismo, SUV, Furgoneta, etc.).
     *
     * @return string|null Tipo de vehículo.
     */
    public function getTipo() {
        return $this->tipo;
    }

    /**
     * Devuelve un listado de objetos Vehiculo aplicando filtros opcionales mediante WHERE TRUE.
     *
     * @param array $filtros Filtros opcionales ('cliente_id', 'matricula').
     * @return Vehiculo[] Array de instancias de Vehiculo.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerVehiculos(array $filtros = []): array {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT * FROM vehiculos WHERE TRUE";
        $params = [];

        if (!empty($filtros['cliente_id'])) {
            $sql .= " AND cliente_id = :cliente_id";
            $params[':cliente_id'] = $filtros['cliente_id'];
        }

        if (!empty($filtros['matricula'])) {
            $sql .= " AND matricula LIKE :matricula";
            $params[':matricula'] = '%' . $filtros['matricula'] . '%';
        }

        $sql .= " ORDER BY id DESC";

        $stmt = $conexion->prepare($sql);
        $stmt->execute($params);

        $vehiculos = [];
        while ($fila = $stmt->fetch(PDO::FETCH_OBJ)) {
            $vehiculos[] = new Vehiculo(
                $fila->id,
                $fila->cliente_id,
                $fila->matricula,
                $fila->marca,
                $fila->modelo,
                $fila->anio,
                $fila->tipo
            );
        }
        return $vehiculos;
    }

    /**
     * Busca un vehículo en la base de datos por su clave primaria.
     *
     * @param int $id ID del vehículo.
     * @return Vehiculo|null Instancia de Vehiculo o null si no existe.
     * @throws PDOException Si ocurre un error en la consulta SQL.
     */
    public static function obtenerVehiculoById($id): ?Vehiculo {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT * FROM vehiculos WHERE id = :id LIMIT 1";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_OBJ);

        if (!$fila) {
            return null;
        }

        return new Vehiculo(
            $fila->id,
            $fila->cliente_id,
            $fila->matricula,
            $fila->marca,
            $fila->modelo,
            $fila->anio,
            $fila->tipo
        );
    }

    /**
     * Busca un vehículo en la base de datos a partir de su matrícula exacta.
     *
     * @param string $matricula Matrícula a comprobar.
     * @return Vehiculo|null Instancia de Vehiculo si existe o null si está disponible.
     * @throws PDOException Si ocurre un error en la consulta SQL.
     */
    public static function buscarPorMatricula(string $matricula): ?Vehiculo {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT * FROM vehiculos WHERE matricula = :matricula LIMIT 1";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':matricula' => $matricula]);
        $fila = $stmt->fetch(PDO::FETCH_OBJ);

        if (!$fila) {
            return null;
        }

        return new Vehiculo(
            $fila->id,
            $fila->cliente_id,
            $fila->matricula,
            $fila->marca,
            $fila->modelo,
            $fila->anio,
            $fila->tipo
        );
    }

    /**
     * Elimina un vehículo de la base de datos filtrando por su clave primaria.
     *
     * @param int $id ID del vehículo a eliminar.
     * @return bool True si se eliminó correctamente, false en caso contrario.
     * @throws PDOException Si falla la ejecución de la sentencia.
     */
    public static function borrarVehiculoByPk($id): bool {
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
    public function insertarVehiculo(): bool {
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
    public function modificarVehiculo(): bool {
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