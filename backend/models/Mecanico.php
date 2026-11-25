<?php
/**
 * Clase Mecanico - Modelo de entidad para la gestión de la tabla 'mecanicos'
 *
 * Administra los perfiles técnicos del taller y su vinculación con la tabla 'usuarios'.
 *
 * @author Javier Ferrández Quesada
 * @version 1.3
 */

require_once '../config/Conexion.php';
require_once 'Usuario.php';

class Mecanico {
    private $id;
    private $usuario_id;
    private ?Usuario $usuario;
    private $especialidad;
    private $nombre;
    private $email;
    private $telefono;

    public function __construct(
        $id = null,
        $usuario_id = null,
        $especialidad = null,
        $nombre = null,
        $email = null,
        $telefono = null,
        ?Usuario $usuario = null
    ) {
        $this->id = $id;
        $this->usuario = $usuario;
        $this->usuario_id = $usuario?->getId() ?? $usuario_id;
        $this->especialidad = $especialidad;
        $this->nombre = $nombre;
        $this->email = $email;
        $this->telefono = $telefono;
    }

    public function getId() {
        return $this->id;
    }

    public function getUsuarioId() {
        return $this->usuario?->getId() ?? $this->usuario_id;
    }

    /**
     * Devuelve el objeto Usuario asociado cargándolo si aún no está en memoria.
     *
     * @return Usuario|null
     */
    public function getUsuario(): ?Usuario {
        $uid = $this->getUsuarioId();
        if ($this->usuario === null && !empty($uid)) {
            $this->usuario = Usuario::obtenerUsuarioById($uid);
        }
        return $this->usuario;
    }

    public function setUsuario(?Usuario $usuario): void {
        $this->usuario = $usuario;
        $this->usuario_id = $usuario?->getId();
    }

    public function getEspecialidad() {
        return $this->especialidad;
    }

    public function getNombre() {
        return $this->nombre;
    }

    public function getEmail() {
        return $this->email;
    }

    public function getTelefono() {
        return $this->telefono;
    }

    public function setEspecialidad($especialidad) {
        $this->especialidad = $especialidad;
    }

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

    public function insertarMecanico(): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "INSERT INTO mecanicos (usuario_id, especialidad)
                VALUES (:usuario_id, :especialidad)";

        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':usuario_id'   => $this->getUsuarioId(),
            ':especialidad' => $this->especialidad
        ]);
    }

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

    public static function borrarMecanicoByPk($id): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM mecanicos WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}