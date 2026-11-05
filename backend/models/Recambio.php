<?php
/**
 * Clase Recambio - Modelo de entidad para la gestión de la tabla 'recambios'
 * 
 * Administra el inventario y catálogo de piezas del taller de FerraMotors.
 * 
 * @author Javier Ferrández Quesada
 * @version 1.1
 */

require_once '../config/Conexion.php';

class Recambio {
    private $id;
    private $codigo;
    private $nombre;
    private $descripcion;
    private $precio;
    private $stock;

    /**
     * Constructor de la clase Recambio.
     * Permite la instanciación flexible con parámetros opcionales.
     *
     * @param int|null $id ID del recambio
     * @param string|null $codigo Código único de la pieza
     * @param string|null $nombre Nombre del recambio
     * @param string|null $descripcion Descripción detallada
     * @param float|null $precio Precio unitario
     * @param int|null $stock Cantidad disponible en inventario
     */
    public function __construct($id = null, $codigo = null, $nombre = null, $descripcion = null, $precio = null, $stock = null) {
        $this->id = $id;
        $this->codigo = $codigo;
        $this->nombre = $nombre;
        $this->descripcion = $descripcion;
        $this->precio = $precio;
        $this->stock = $stock;
    }

    /**
     * Devuelve un array asociativo con todos los recambios registrados en la base de datos.
     *
     * @return array Listado completo de recambios.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerRecambios() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT * FROM recambios";
        $stmt = $conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Elimina un recambio de la base de datos filtrando por su clave primaria.
     *
     * @param int $id ID del recambio a eliminar.
     * @return bool True si se eliminó correctamente, false en caso contrario.
     * @throws PDOException Si falla la ejecución de la sentencia.
     */
    public static function borrarRecambioByPk($id) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM recambios WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Inserta un nuevo recambio en el inventario de la base de datos.
     *
     * @return bool True si la inserción fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function insertarRecambio() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "INSERT INTO recambios (codigo, nombre, descripcion, precio, stock) 
                VALUES (:codigo, :nombre, :descripcion, :precio, :stock)";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':codigo'      => $this->codigo,
            ':nombre'      => $this->nombre,
            ':descripcion' => $this->descripcion,
            ':precio'      => $this->precio,
            ':stock'       => $this->stock
        ]);
    }

    /**
     * Actualiza los datos de un recambio existente en el inventario.
     *
     * @return bool True si la modificación fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function modificarRecambio() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "UPDATE recambios 
                SET codigo = :codigo, 
                    nombre = :nombre, 
                    descripcion = :descripcion, 
                    precio = :precio, 
                    stock = :stock 
                WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':id'          => $this->id,
            ':codigo'      => $this->codigo,
            ':nombre'      => $this->nombre,
            ':descripcion' => $this->descripcion,
            ':precio'      => $this->precio,
            ':stock'       => $this->stock
        ]);
    }
}