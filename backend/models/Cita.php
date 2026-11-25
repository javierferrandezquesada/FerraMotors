<?php
/**
 * Clase Cita - Modelo de entidad para la gestión de la tabla 'citas'
 *
 * Trabaja con objetos de dominio relacionados (Vehiculo y Mecanico) encapsulando
 * la persistencia y consultas en MySQL mediante PDO.
 *
 * @author Javier Ferrández Quesada
 * @version 2.1
 */

require_once '../config/Conexion.php';
require_once 'Vehiculo.php';
require_once 'Mecanico.php';

class Cita {
    private $id;
    private $vehiculo_id;
    private ?Vehiculo $vehiculo;
    private $mecanico_id;
    private ?Mecanico $mecanico;
    private $fecha_hora;
    private $motivo;
    private $horas_trabajo;
    private $estado;

    public function __construct(
        $id = null,
        $vehiculo_id = null,
        $mecanico_id = null,
        $fecha_hora = null,
        $motivo = null,
        $horas_trabajo = 0.00,
        $estado = 'pendiente',
        ?Vehiculo $vehiculo = null,
        ?Mecanico $mecanico = null
    ) {
        $this->id = $id;
        $this->vehiculo = $vehiculo;
        $this->vehiculo_id = $vehiculo?->getId() ?? $vehiculo_id;
        $this->mecanico = $mecanico;
        $this->mecanico_id = $mecanico?->getId() ?? $mecanico_id;
        $this->fecha_hora = $fecha_hora;
        $this->motivo = $motivo;
        $this->horas_trabajo = $horas_trabajo;
        $this->estado = $estado;
    }

    public function getId() {
        return $this->id;
    }

    public function getVehiculoId() {
        return $this->vehiculo?->getId() ?? $this->vehiculo_id;
    }

    public function getVehiculo(): ?Vehiculo {
        if ($this->vehiculo === null && !empty($this->vehiculo_id)) {
            $this->vehiculo = Vehiculo::obtenerVehiculoById($this->vehiculo_id);
        }
        return $this->vehiculo;
    }

    public function setVehiculo(?Vehiculo $vehiculo): void {
        $this->vehiculo = $vehiculo;
        $this->vehiculo_id = $vehiculo?->getId();
    }

    public function getMecanicoId() {
        return $this->mecanico?->getId() ?? $this->mecanico_id;
    }

    public function getMecanico(): ?Mecanico {
        if ($this->mecanico === null && !empty($this->mecanico_id)) {
            $this->mecanico = Mecanico::getMecanicoById($this->mecanico_id);
        }
        return $this->mecanico;
    }

    public function setMecanico(?Mecanico $mecanico): void {
        $this->mecanico = $mecanico;
        $this->mecanico_id = $mecanico?->getId();
    }

    public function setMecanicoId($mecanico_id) {
        $this->mecanico_id = $mecanico_id;
        if ($this->mecanico !== null && $this->mecanico->getId() != $mecanico_id) {
            $this->mecanico = null;
        }
    }

    public function getFechaHora() {
        return $this->fecha_hora;
    }

    public function getMotivo() {
        return $this->motivo;
    }

    public function getHorasTrabajo() {
        return $this->horas_trabajo;
    }

    public function getEstado() {
        return $this->estado;
    }

    public function setFechaHora($fecha_hora) {
        $this->fecha_hora = $fecha_hora;
    }

    public function setMotivo($motivo) {
        $this->motivo = $motivo;
    }

    public function setHorasTrabajo($horas_trabajo) {
        $this->horas_trabajo = $horas_trabajo;
    }

    public function setEstado($estado) {
        $this->estado = $estado;
    }

    /**
     * Devuelve un listado de objetos Cita aplicando filtros opcionales.
     *
     * @param array $filtros Filtros ('id', 'cliente_id', 'mecanico_id', 'estado').
     * @return Cita[]
     */
    public static function obtenerCitas(array $filtros = []): array {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT c.*
                FROM citas c
                INNER JOIN vehiculos v ON c.vehiculo_id = v.id
                WHERE TRUE";
        $params = [];

        if (!empty($filtros['id'])) {
            $sql .= " AND c.id = :id";
            $params[':id'] = $filtros['id'];
        }

        if (!empty($filtros['cliente_id'])) {
            $sql .= " AND v.cliente_id = :cliente_id";
            $params[':cliente_id'] = $filtros['cliente_id'];
        }

        if (!empty($filtros['mecanico_id'])) {
            $sql .= " AND c.mecanico_id = :mecanico_id";
            $params[':mecanico_id'] = $filtros['mecanico_id'];
        }

        if (!empty($filtros['estado'])) {
            $sql .= " AND c.estado = :estado";
            $params[':estado'] = $filtros['estado'];
        }

        $sql .= " ORDER BY c.fecha_hora DESC, c.id DESC";

        $stmt = $conexion->prepare($sql);
        $stmt->execute($params);

        $citas = [];
        while ($fila = $stmt->fetch(PDO::FETCH_OBJ)) {
            $citas[] = new Cita(
                $fila->id,
                $fila->vehiculo_id,
                $fila->mecanico_id,
                $fila->fecha_hora,
                $fila->motivo,
                $fila->horas_trabajo,
                $fila->estado
            );
        }

        return $citas;
    }

    /**
     * Devuelve las horas (HH:MM) de citas activas en una fecha (YYYY-MM-DD).
     *
     * @param string $fecha
     * @param int|null $excluirId
     * @return string[]
     */
    public static function obtenerHorasOcupadasPorFecha(string $fecha, ?int $excluirId = null): array {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT TIME_FORMAT(fecha_hora, '%H:%i') AS hora
                FROM citas
                WHERE DATE(fecha_hora) = :fecha
                  AND estado <> 'cancelada'";
        $params = [':fecha' => $fecha];

        if (!empty($excluirId)) {
            $sql .= " AND id <> :excluir_id";
            $params[':excluir_id'] = $excluirId;
        }

        $stmt = $conexion->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
    }

    /**
     * Comprueba si existe una cita activa dentro de un margen en minutos respecto a $fechaHora.
     *
     * @param string $fechaHora
     * @param int $margenMinutos
     * @param int|null $excluirId
     * @return bool
     */
    public static function existeSolapamiento(string $fechaHora, int $margenMinutos = 30, ?int $excluirId = null): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT COUNT(*)
                FROM citas
                WHERE estado <> 'cancelada'
                  AND ABS(TIMESTAMPDIFF(MINUTE, fecha_hora, :fecha_hora)) < :margen";
        $params = [
            ':fecha_hora' => $fechaHora,
            ':margen'     => $margenMinutos
        ];

        if (!empty($excluirId)) {
            $sql .= " AND id <> :excluir_id";
            $params[':excluir_id'] = $excluirId;
        }

        $stmt = $conexion->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Devuelve las líneas de recambios imputadas a una cita para el cálculo de facturación.
     *
     * @param int $citaId
     * @return array
     */
    public static function obtenerRecambiosCita(int $citaId): array {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT cr.id,
                       cr.cantidad,
                       r.nombre,
                       r.precio AS precio_unitario,
                       ROUND(cr.cantidad * r.precio, 2) AS subtotal
                FROM citas_recambios cr
                INNER JOIN recambios r ON cr.recambio_id = r.id
                WHERE cr.cita_id = :cita_id";

        $stmt = $conexion->prepare($sql);
        $stmt->execute([':cita_id' => $citaId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function insertarCita(): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "INSERT INTO citas (vehiculo_id, mecanico_id, fecha_hora, motivo, horas_trabajo, estado)
                VALUES (:vehiculo_id, :mecanico_id, :fecha_hora, :motivo, :horas_trabajo, :estado)";

        $stmt = $conexion->prepare($sql);
        $ok = $stmt->execute([
            ':vehiculo_id'   => $this->getVehiculoId(),
            ':mecanico_id'   => $this->getMecanicoId(),
            ':fecha_hora'    => $this->fecha_hora,
            ':motivo'        => $this->motivo,
            ':horas_trabajo' => $this->horas_trabajo,
            ':estado'        => $this->estado
        ]);

        if ($ok) {
            $this->id = (int)$conexion->lastInsertId();
        }

        return $ok;
    }

    public function modificarCita(): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "UPDATE citas
                SET vehiculo_id = :vehiculo_id,
                    mecanico_id = :mecanico_id,
                    fecha_hora = :fecha_hora,
                    motivo = :motivo,
                    horas_trabajo = :horas_trabajo,
                    estado = :estado
                WHERE id = :id";

        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':id'            => $this->id,
            ':vehiculo_id'   => $this->getVehiculoId(),
            ':mecanico_id'   => $this->getMecanicoId(),
            ':fecha_hora'    => $this->fecha_hora,
            ':motivo'        => $this->motivo,
            ':horas_trabajo' => $this->horas_trabajo,
            ':estado'        => $this->estado
        ]);
    }
}