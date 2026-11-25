<?php
/**
 * Clase Cliente - Modelo de entidad para la gestión de la tabla 'clientes'
 *
 * Hereda de la clase Usuario para reutilizar datos de cuenta e integrar la clave específica DNI.
 *
 * @author Javier Ferrández Quesada
 * @version 2.1
 */

require_once '../config/Conexion.php';
require_once 'Usuario.php';

class Cliente extends Usuario {
    private $cliente_id;
    private $usuario_id;
    private ?Usuario $usuario;
    private $dni;

    public function __construct(
        $cliente_id = null,
        $usuario_id = null,
        $dni = null,
        $nombre = null,
        $email = null,
        $telefono = null,
        $contrasena = null,
        ?Usuario $usuario = null
    ) {
        $idCuenta = $usuario?->getId() ?? $usuario_id;
        parent::__construct($idCuenta, $nombre, $email, $telefono, $contrasena, 'cliente');
        $this->cliente_id = $cliente_id;
        $this->usuario = $usuario;
        $this->usuario_id = $idCuenta;
        $this->dni = $dni;
    }

    public function getClienteId() {
        return $this->cliente_id;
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

    public function getDni() {
        return $this->dni;
    }

    public static function getClienteByUsuarioId($usuarioId): ?Cliente {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT c.id AS cliente_id, c.usuario_id, c.dni, u.nombre, u.email, u.telefono
                FROM clientes c
                INNER JOIN usuarios u ON c.usuario_id = u.id
                WHERE c.usuario_id = :usuario_id
                LIMIT 1";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':usuario_id' => $usuarioId]);
        $fila = $stmt->fetch(PDO::FETCH_OBJ);

        if (!$fila) {
            return null;
        }

        return new Cliente(
            $fila->cliente_id,
            $fila->usuario_id,
            $fila->dni,
            $fila->nombre,
            $fila->email,
            $fila->telefono
        );
    }

    public static function obtenerClientes(): array {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT c.id AS cliente_id, c.dni, u.id AS usuario_id, u.nombre, u.email, u.telefono
                FROM clientes c
                INNER JOIN usuarios u ON c.usuario_id = u.id
                WHERE TRUE";
        $stmt = $conexion->prepare($sql);
        $stmt->execute();

        $clientes = [];
        while ($fila = $stmt->fetch(PDO::FETCH_OBJ)) {
            $clientes[] = new Cliente(
                $fila->cliente_id,
                $fila->usuario_id,
                $fila->dni,
                $fila->nombre,
                $fila->email,
                $fila->telefono
            );
        }
        return $clientes;
    }

    public static function borrarClienteByPk($id): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM clientes WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    public function insertarCliente(): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "INSERT INTO clientes (usuario_id, dni)
                VALUES (:usuario_id, :dni)";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':usuario_id' => $this->getUsuarioId(),
            ':dni'        => $this->dni
        ]);
    }

    public function modificarCliente(): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "UPDATE clientes
                SET usuario_id = :usuario_id,
                    dni = :dni
                WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':id'         => $this->cliente_id,
            ':usuario_id' => $this->getUsuarioId(),
            ':dni'        => $this->dni
        ]);
    }
}