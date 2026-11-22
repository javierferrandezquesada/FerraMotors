<?php
/**
 * Clase Cita - Modelo de entidad para la gestión de la tabla 'citas'
 *
 * Administra las solicitudes de cita previa y las intervenciones en el taller.
 *
 * @author Javier Ferrández Quesada
 * @version 1.4
 */

require_once '../config/Conexion.php';

class Cita {
    private $id;
    private $vehiculo_id;
    private $mecanico_id;
    private $fecha_hora;
    private $motivo;
    private $horas_trabajo;
    private $estado;

    /**
     * Constructor de la clase Cita.
     * Permite la instanciación flexible con parámetros opcionales.
     *
     * @param int|null $id ID de la cita
     * @param int|null $vehiculo_id ID del vehículo asociado
     * @param int|null $mecanico_id ID del mecánico asignado
     * @param string|null $fecha_hora Fecha y hora de la cita
     * @param string|null $motivo Motivo de la intervención
     * @param float|null $horas_trabajo Horas de trabajo dedicadas
     * @param string|null $estado Estado de la cita ('pendiente', 'en_proceso', 'completada', 'cancelada')
     */
    public function __construct($id = null, $vehiculo_id = null, $mecanico_id = null, $fecha_hora = null, $motivo = null, $horas_trabajo = 0.00, $estado = 'pendiente') {
        $this->id = $id;
        $this->vehiculo_id = $vehiculo_id;
        $this->mecanico_id = $mecanico_id;
        $this->fecha_hora = $fecha_hora;
        $this->motivo = $motivo;
        $this->horas_trabajo = $horas_trabajo;
        $this->estado = $estado;
    }

    /**
     * Obtiene el ID de la cita.
     *
     * @return int|null ID de la cita.
     */
    public function getId() {
        return $this->id;
    }

    /**
     * Obtiene el ID del vehículo asociado.
     *
     * @return int|null ID del vehículo.
     */
    public function getVehiculoId() {
        return $this->vehiculo_id;
    }

    /**
     * Obtiene el ID del mecánico asignado.
     *
     * @return int|null ID del mecánico.
     */
    public function getMecanicoId() {
        return $this->mecanico_id;
    }

    /**
     * Obtiene la fecha y hora de la cita.
     *
     * @return string|null Fecha y hora en formato SQL.
     */
    public function getFechaHora() {
        return $this->fecha_hora;
    }

    /**
     * Obtiene el motivo de la cita.
     *
     * @return string|null Motivo de la intervención.
     */
    public function getMotivo() {
        return $this->motivo;
    }

    /**
     * Obtiene las horas de trabajo imputadas.
     *
     * @return float Horas de trabajo.
     */
    public function getHorasTrabajo() {
        return $this->horas_trabajo;
    }

    /**
     * Obtiene el estado actual de la cita.
     *
     * @return string|null Estado de la cita.
     */
    public function getEstado() {
        return $this->estado;
    }

    /**
     * Asigna un mecánico responsable a la cita.
     *
     * @param int|null $mecanico_id ID del mecánico o null para desasignar.
     * @return void
     */
    public function setMecanicoId($mecanico_id) {
        $this->mecanico_id = $mecanico_id;
    }

    /**
     * Actualiza la fecha y hora programada de la cita.
     *
     * @param string $fecha_hora Fecha y hora en formato 'YYYY-MM-DD HH:MM:SS'.
     * @return void
     */
    public function setFechaHora($fecha_hora) {
        $this->fecha_hora = $fecha_hora;
    }

    /**
     * Actualiza el motivo de la intervención.
     *
     * @param string $motivo Descripción del motivo.
     * @return void
     */
    public function setMotivo($motivo) {
        $this->motivo = $motivo;
    }

    /**
     * Actualiza las horas de trabajo dedicadas a la intervención.
     *
     * @param float $horas_trabajo Total de horas trabajadas.
     * @return void
     */
    public function setHorasTrabajo($horas_trabajo) {
        $this->horas_trabajo = $horas_trabajo;
    }

    /**
     * Actualiza el estado de la cita.
     *
     * @param string $estado Nuevo estado ('pendiente', 'en_proceso', 'completada', 'cancelada').
     * @return void
     */
    public function setEstado($estado) {
        $this->estado = $estado;
    }

    /**
     * Devuelve un array de objetos Cita filtrados dinámicamente.
     *
     * @param array $filtros Filtros opcionales ('id', 'cliente_id', 'vehiculo_id', 'mecanico_id', 'estado').
     * @return Cita[] Listado de objetos Cita.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerCitas($filtros = []) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT c.* 
                FROM citas c 
                INNER JOIN vehiculos v ON c.vehiculo_id = v.id 
                WHERE TRUE";
        $parametros = [];

        if (!empty($filtros['id'])) {
            $sql .= " AND c.id = :id";
            $parametros[':id'] = $filtros['id'];
        }

        if (!empty($filtros['cliente_id'])) {
            $sql .= " AND v.cliente_id = :cliente_id";
            $parametros[':cliente_id'] = $filtros['cliente_id'];
        }

        if (!empty($filtros['vehiculo_id'])) {
            $sql .= " AND c.vehiculo_id = :vehiculo_id";
            $parametros[':vehiculo_id'] = $filtros['vehiculo_id'];
        }

        if (!empty($filtros['mecanico_id'])) {
            $sql .= " AND c.mecanico_id = :mecanico_id";
            $parametros[':mecanico_id'] = $filtros['mecanico_id'];
        }

        if (!empty($filtros['estado'])) {
            $sql .= " AND c.estado = :estado";
            $parametros[':estado'] = $filtros['estado'];
        }

        $sql .= " ORDER BY c.fecha_hora DESC";

        $stmt = $conexion->prepare($sql);
        $stmt->execute($parametros);
        $filas = $stmt->fetchAll(PDO::FETCH_OBJ);

        $citas = [];
        foreach ($filas as $fila) {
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
     * Comprueba si existe alguna cita activa (no cancelada) dentro del margen
     * de minutos indicado respecto a la fecha y hora solicitadas.
     *
     * @param string $fechaHora Fecha y hora en formato 'YYYY-MM-DD HH:MM:SS'.
     * @param int $margenMinutos Margen mínimo de separación en minutos (por defecto 30).
     * @param int|null $excluirId ID de cita a excluir de la comprobación (útil al editar).
     * @return bool True si hay conflicto de horario, false si el hueco está libre.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function existeSolapamiento($fechaHora, $margenMinutos = 30, $excluirId = null) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT COUNT(*) 
                FROM citas 
                WHERE estado <> 'cancelada' 
                  AND ABS(TIMESTAMPDIFF(MINUTE, fecha_hora, :fecha_hora)) < :margen";

        if (!empty($excluirId)) {
            $sql .= " AND id <> :excluir_id";
        }

        $stmt = $conexion->prepare($sql);
        $stmt->bindValue(':fecha_hora', $fechaHora, PDO::PARAM_STR);
        $stmt->bindValue(':margen', (int)$margenMinutos, PDO::PARAM_INT);

        if (!empty($excluirId)) {
            $stmt->bindValue(':excluir_id', (int)$excluirId, PDO::PARAM_INT);
        }

        $stmt->execute();

        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Devuelve las horas ('HH:MM') de las citas activas (no canceladas)
     * registradas en una fecha concreta.
     *
     * @param string $fecha Fecha en formato 'YYYY-MM-DD'.
     * @param int|null $excluirId ID de cita a excluir (útil al reprogramar una cita existente).
     * @return string[] Listado de horas ocupadas en formato 'HH:MM'.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerHorasOcupadasPorFecha($fecha, $excluirId = null) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT DATE_FORMAT(fecha_hora, '%H:%i') AS hora 
                FROM citas 
                WHERE DATE(fecha_hora) = :fecha 
                  AND estado <> 'cancelada'";

        $parametros = [':fecha' => $fecha];

        if (!empty($excluirId)) {
            $sql .= " AND id <> :excluir_id";
            $parametros[':excluir_id'] = (int)$excluirId;
        }

        $sql .= " ORDER BY fecha_hora ASC";

        $stmt = $conexion->prepare($sql);
        $stmt->execute($parametros);

        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /**
     * Inserta una nueva cita en la base de datos.
     *
     * @return bool True si la inserción fue exitosa.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function insertarCita() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "INSERT INTO citas (vehiculo_id, mecanico_id, fecha_hora, motivo, horas_trabajo, estado) 
                VALUES (:vehiculo_id, :mecanico_id, :fecha_hora, :motivo, :horas_trabajo, :estado)";

        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':vehiculo_id'   => $this->vehiculo_id,
            ':mecanico_id'   => $this->mecanico_id,
            ':fecha_hora'    => $this->fecha_hora,
            ':motivo'        => $this->motivo,
            ':horas_trabajo' => $this->horas_trabajo,
            ':estado'        => $this->estado
        ]);
    }

    /**
     * Actualiza los datos de una cita existente.
     *
     * @return bool True si la modificación fue exitosa.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function modificarCita() {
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
            ':vehiculo_id'   => $this->vehiculo_id,
            ':mecanico_id'   => $this->mecanico_id,
            ':fecha_hora'    => $this->fecha_hora,
            ':motivo'        => $this->motivo,
            ':horas_trabajo' => $this->horas_trabajo,
            ':estado'        => $this->estado
        ]);
    }

    /**
     * Elimina una cita de la base de datos filtrando por su clave primaria.
     *
     * @param int $id ID de la cita a eliminar.
     * @return bool True si se eliminó correctamente.
     * @throws PDOException Si falla la ejecución de la sentencia.
     */
    public static function borrarCitaByPk($id) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM citas WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}