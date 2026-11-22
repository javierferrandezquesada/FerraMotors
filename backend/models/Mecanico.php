<?php
/**
 * Clase Mecanico - Modelo de entidad para la gestión de la tabla 'mecanicos'
 * 
 * Administra los perfiles técnicos del taller y su vinculación con la tabla 'usuarios'.
 * 
 * @author Javier Ferrández Quesada
 * @version 1.0
 */

require_once '../config/Conexion.php';

class Mecanico {
    private $id;
    private $usuario_id;
    private $especialidad;
    private $nombre;
    private $email;
    private $telefono;

    /**
     * Constructor de la clase Mecanico.
     * Permite la instanciación flexible con parámetros opcionales.
     *
     * @param int|null $id ID del mecánico en la tabla 'mecanicos'
     * @param int|null $usuario_id ID del usuario asociado en la tabla 'usuarios'
     * @param string|null $especialidad Especialidad técnica del mecánico
     * @param string|null $nombre Nombre completo (obtenido mediante JOIN con usuarios)
     * @param string|null $email Correo electrónico (obtenido mediante JOIN con usuarios)
     * @param string|null $telefono Teléfono de contacto (obtenido mediante JOIN con usuarios)
     */
    public function __construct($id = null, $usuario_id = null, $especialidad = null, $nombre = null, $email = null, $telefono = null) {
        $this->id = $id;
        $this->usuario_id = $usuario_id;
        $this->especialidad = $especialidad;
        $this->nombre = $nombre;
        $this->email = $email;
        $this->telefono = $telefono;
    }

    /**
     * Obtiene el ID del mecánico.
     *
     * @return int|null ID del mecánico.
     */
    public function getId() {
        return $this->id;
    }

    /**
     * Obtiene el ID de usuario asociado al mecánico.
     *
     * @return int|null ID de usuario.
     */
    public function getUsuarioId() {
        return $this->usuario_id;
    }

    /**
     * Obtiene la especialidad del mecánico.
     *
     * @return string|null Especialidad técnica.
     */
    public function getEspecialidad() {
        return $this->especialidad;
    }

    /**
     * Obtiene el nombre completo del mecánico.
     *
     * @return string|null Nombre del mecánico.
     */
    public function getNombre() {
        return $this->nombre;
    }

    /**
     * Obtiene el correo electrónico del mecánico.
     *
     * @return string|null Correo electrónico.
     */
    public function getEmail() {
        return $this->email;
    }

    /**
     * Obtiene el teléfono del mecánico.
     *
     * @return string|null Teléfono de contacto.
     */
    public function getTelefono() {
        return $this->telefono;
    }

    /**
     * Establece la especialidad del mecánico.
     *
     * @param string $especialidad Nueva especialidad.
     * @return void
     */
    public function setEspecialidad($especialidad) {
        $this->especialidad = $especialidad;
    }

    /**
     * Devuelve un listado de objetos Mecanico con sus datos de usuario asociados.
     *
     * @return Mecanico[] Array de instancias de Mecanico.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerMecanicos(): array {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT m.id, m.usuario_id, m.especialidad, u.nombre, u.email, u.telefono 
                FROM mecanicos m 
                INNER JOIN usuarios u ON m.usuario_id = u.id 
                WHERE TRUE 
                ORDER BY u.nombre ASC";

        $stmt = $conexion->prepare($sql);
        $stmt->execute();

        $mecanicos = [];
        while ($fila = $stmt->fetch(PDO::FETCH_OBJ)) {
            $mecanicos[] = new Mecanico(
                $fila->id,
                $fila->usuario_id,
                $fila->especialidad,
                $fila->nombre,
                $fila->email,
                $fila->telefono
            );
        }

        return $mecanicos;
    }

    /**
     * Busca un mecánico en la base de datos por su clave primaria.
     *
     * @param int $id ID del mecánico.
     * @return Mecanico|null Instancia de Mecanico o null si no existe.
     * @throws PDOException Si ocurre un error en la consulta SQL.
     */
    public static function getMecanicoById($id): ?Mecanico {
        if (empty($id)) {
            return null;
        }

        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT m.id, m.usuario_id, m.especialidad, u.nombre, u.email, u.telefono 
                FROM mecanicos m 
                INNER JOIN usuarios u ON m.usuario_id = u.id 
                WHERE m.id = :id 
                LIMIT 1";

        $stmt = $conexion->prepare($sql);
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_OBJ);

        if (!$fila) {
            return null;
        }

        return new Mecanico(
            $fila->id,
            $fila->usuario_id,
            $fila->especialidad,
            $fila->nombre,
            $fila->email,
            $fila->telefono
        );
    }

    /**
     * Busca un perfil de mecánico a partir de su ID de usuario.
     *
     * @param int $usuarioId ID en la tabla 'usuarios'.
     * @return Mecanico|null Instancia de Mecanico o null si no existe.
     * @throws PDOException Si ocurre un error en la consulta SQL.
     */
    public static function getMecanicoByUsuarioId($usuarioId): ?Mecanico {
        if (empty($usuarioId)) {
            return null;
        }

        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT m.id, m.usuario_id, m.especialidad, u.nombre, u.email, u.telefono 
                FROM mecanicos m 
                INNER JOIN usuarios u ON m.usuario_id = u.id 
                WHERE m.usuario_id = :usuario_id 
                LIMIT 1";

        $stmt = $conexion->prepare($sql);
        $stmt->execute([':usuario_id' => $usuarioId]);
        $fila = $stmt->fetch(PDO::FETCH_OBJ);

        if (!$fila) {
            return null;
        }

        return new Mecanico(
            $fila->id,
            $fila->usuario_id,
            $fila->especialidad,
            $fila->nombre,
            $fila->email,
            $fila->telefono
        );
    }

    /**
     * Inserta un nuevo perfil de mecánico en la base de datos.
     *
     * @return bool True si la inserción fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function insertarMecanico(): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "INSERT INTO mecanicos (usuario_id, especialidad) 
                VALUES (:usuario_id, :especialidad)";

        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':usuario_id'   => $this->usuario_id,
            ':especialidad' => $this->especialidad
        ]);
    }

    /**
     * Actualiza la especialidad de un mecánico existente.
     *
     * @return bool True si la modificación fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function modificarMecanico(): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "UPDATE mecanicos 
                SET especialidad = :especialidad 
                WHERE id = :id";

        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':id'           => $this->id,
            ':especialidad' => $this->especialidad
        ]);
    }

    /**
     * Elimina un mecánico de la base de datos filtrando por su clave primaria.
     *
     * @param int $id ID del mecánico a eliminar.
     * @return bool True si se eliminó correctamente, false en caso contrario.
     * @throws PDOException Si falla la ejecución de la sentencia.
     */
    public static function borrarMecanicoByPk($id): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM mecanicos WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}