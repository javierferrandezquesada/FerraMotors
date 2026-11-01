<?php

require_once 'conexion.php';

class Usuario {
    private $id;
    private $nombre;
    private $email;
    private $telefono;
    private $contrasena;
    private $rol;

    // Constructor con parámetros opcionales para emular polimorfismo
    public function __construct($id = null, $nombre = null, $email = null, $telefono = null, $contrasena = null, $rol = null) {
        $this->id = $id;
        $this->nombre = $nombre;
        $this->email = $email;
        $this->telefono = $telefono;
        $this->contrasena = $contrasena;
        $this->rol = $rol;
    }


    
    // MÉTODOS CRUD

    /**
     * Devuelve un array asociativo con todos los usuarios registrados.
     */
    public static function obtenerUsuarios() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT * FROM usuarios";
        $stmt = $conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Elimina un usuario filtrando por su clave primaria (id).
     */
    public static function borrarUsuarioByPk($id) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM usuarios WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Inserta un nuevo usuario en la base de datos cifrando la contraseña con Bcrypt.
     */
    public function insertarUsuario() {
        $conexion = Conexion::getInstancia()->getConexion();

        // Cifrado con Bcrypt antes de guardar
        $passHash = password_hash($this->contrasena, PASSWORD_BCRYPT);

        $sql = "INSERT INTO usuarios (nombre, email, telefono, contrasena, rol) 
                VALUES (:nombre, :email, :telefono, :contrasena, :rol)";

        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':nombre'     => $this->nombre,
            ':email'      => $this->email,
            ':telefono'   => $this->telefono,
            ':contrasena' => $passHash,
            ':rol'        => $this->rol
        ]);
    }

    /**
     * Actualiza los datos de un usuario existente.
     */
    public function modificarUsuario() {
        $conexion = Conexion::getInstancia()->getConexion();

        $sql = "UPDATE usuarios 
                SET nombre = :nombre, 
                    email = :email, 
                    telefono = :telefono, 
                    contrasena = :contrasena, 
                    rol = :rol 
                WHERE id = :id";

        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':id'         => $this->id,
            ':nombre'     => $this->nombre,
            ':email'      => $this->email,
            ':telefono'   => $this->telefono,
            ':contrasena' => $this->contrasena,
            ':rol'        => $this->rol
        ]);
    }
}