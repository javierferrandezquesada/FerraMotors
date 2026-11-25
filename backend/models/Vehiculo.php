<?php
/**
 * Clase Vehiculo - Modelo de entidad para la gestión de la tabla 'vehiculos'
 *
 * Administra el inventario y propiedad de los vehículos registrados por los clientes del taller.
 *
 * @author Javier Ferrández Quesada
 * @version 2.1
 */

require_once '../config/Conexion.php';
require_once 'Cliente.php';

class Vehiculo {
    private $id;
    private $cliente_id;
    private ?Cliente $cliente;
    private $matricula;
    private $marca;
    private $modelo;
    private $anio;
    private $tipo;

    public function __construct(
        $id = null,
        $cliente_id = null,
        $matricula = null,
        $marca = null,
        $modelo = null,
        $anio = null,
        $tipo = null,
        ?Cliente $cliente = null
    ) {
        $this->id = $id;
        $this->cliente = $cliente;
        $this->cliente_id = $cliente?->getClienteId() ?? $cliente_id;
        $this->matricula = $matricula;
        $this->marca = $marca;
        $this->modelo = $modelo;
        $this->anio = $anio;
        $this->tipo = $tipo;
    }

    public function getId() {
        return $this->id;
    }

    public function getClienteId() {
        return $this->cliente?->getClienteId() ?? $this->cliente_id;
    }

    /**
     * Obtiene el objeto Cliente propietario cargándolo si aún no está en memoria.
     *
     * @return Cliente|null
     */
    public function getCliente(): ?Cliente {
        $clienteId = $this->getClienteId();
        if ($this->cliente === null && !empty($clienteId)) {
            foreach (Cliente::obtenerClientes() as $c) {
                if ((int)$c->getClienteId() === (int)$clienteId) {
                    $this->cliente = $c;
                    break;
                }
            }
        }
        return $this->cliente;
    }

    public function setCliente(?Cliente $cliente): void {
        $this->cliente = $cliente;
        $this->cliente_id = $cliente?->getClienteId();
    }

    public function getMatricula() {
        return $this->matricula;
    }

    public function getMarca() {
        return $this->marca;
    }

    public function getModelo() {
        return $this->modelo;
    }

    public function getAnio() {
        return $this->anio;
    }

    public function getTipo() {
        return $this->tipo;
    }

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

    public static function borrarVehiculoByPk($id): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM vehiculos WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    public function insertarVehiculo(): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "INSERT INTO vehiculos (cliente_id, matricula, marca, modelo, anio, tipo)
                VALUES (:cliente_id, :matricula, :marca, :modelo, :anio, :tipo)";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':cliente_id' => $this->getClienteId(),
            ':matricula'  => $this->matricula,
            ':marca'      => $this->marca,
            ':modelo'     => $this->modelo,
            ':anio'       => $this->anio,
            ':tipo'       => $this->tipo
        ]);
    }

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
            ':cliente_id' => $this->getClienteId(),
            ':matricula'  => $this->matricula,
            ':marca'      => $this->marca,
            ':modelo'     => $this->modelo,
            ':anio'       => $this->anio,
            ':tipo'       => $this->tipo
        ]);
    }
}