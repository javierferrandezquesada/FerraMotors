<?php
/**
 * Clase Cita - Modelo de entidad para la gestión de la tabla 'citas'
 * 
 * Administra las solicitudes de cita previa y las intervenciones en el taller.
 * 
 * @author Javier Ferrández Quesada
 * @version 1.1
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
     * Devuelve un array asociativo con todas las citas registradas en la base de datos.
     *
     * @return array Listado completo de citas.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerCitas() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT * FROM citas";
        $stmt = $conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Elimina una cita de la base de datos filtrando por su clave primaria.
     *
     * @param int $id ID de la cita a eliminar.
     * @return bool True si se eliminó correctamente, false en caso contrario.
     * @throws PDOException Si falla la ejecución de la sentencia.
     */
    public static function borrarCitaByPk($id) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM citas WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Inserta una nueva cita en la base de datos.
     *
     * @return bool True si la inserción fue exitosa, false en caso contrario.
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
     * @return bool True si la modificación fue exitosa, false en caso contrario.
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
}