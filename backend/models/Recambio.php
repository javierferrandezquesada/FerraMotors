<?php
/**
 * Clase Recambio - Modelo de entidad para la gestión de la tabla 'recambios'
 * 
 * Administra el inventario y catálogo de piezas del taller de FerraMotors.
 * 
 * @author Javier Ferrández Quesada
 * @version 2.0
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
     * Obtiene el ID del recambio.
     *
     * @return int|null ID del recambio.
     */
    public function getId() {
        return $this->id;
    }

    /**
     * Obtiene el código único de referencia de la pieza.
     *
     * @return string|null Código del recambio.
     */
    public function getCodigo() {
        return $this->codigo;
    }

    /**
     * Obtiene el nombre del recambio.
     *
     * @return string|null Nombre de la pieza.
     */
    public function getNombre() {
        return $this->nombre;
    }

    /**
     * Obtiene la descripción detallada del recambio.
     *
     * @return string|null Descripción de la pieza.
     */
    public function getDescripcion() {
        return $this->descripcion;
    }

    /**
     * Obtiene el precio unitario del recambio.
     *
     * @return float|null Precio unitario.
     */
    public function getPrecio() {
        return $this->precio;
    }

    /**
     * Obtiene las unidades disponibles en inventario.
     *
     * @return int|null Stock disponible.
     */
    public function getStock() {
        return $this->stock;
    }

    /**
     * Establece las unidades disponibles en stock.
     *
     * @param int $stock Nueva cantidad en inventario.
     * @return void
     */
    public function setStock($stock) {
        $this->stock = $stock;
    }

    /**
     * Devuelve un listado de objetos Recambio registrados en la base de datos.
     *
     * @param bool $soloConStock Si es true, filtra únicamente piezas con stock mayor que 0.
     * @return Recambio[] Array de instancias de Recambio.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerRecambios(bool $soloConStock = false): array {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT * FROM recambios WHERE TRUE";

        if ($soloConStock) {
            $sql .= " AND stock > 0";
        }

        $sql .= " ORDER BY nombre ASC";

        $stmt = $conexion->prepare($sql);
        $stmt->execute();

        $recambios = [];
        while ($fila = $stmt->fetch(PDO::FETCH_OBJ)) {
            $recambios[] = new Recambio(
                $fila->id,
                $fila->codigo,
                $fila->nombre,
                $fila->descripcion,
                $fila->precio,
                $fila->stock
            );
        }

        return $recambios;
    }

    /**
     * Busca un recambio en la base de datos por su clave primaria.
     *
     * @param int $id ID del recambio.
     * @return Recambio|null Instancia de Recambio o null si no existe.
     * @throws PDOException Si ocurre un error en la consulta SQL.
     */
    public static function obtenerRecambioById($id): ?Recambio {
        if (empty($id)) {
            return null;
        }

        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT * FROM recambios WHERE id = :id LIMIT 1";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch(PDO::FETCH_OBJ);

        if (!$fila) {
            return null;
        }

        return new Recambio(
            $fila->id,
            $fila->codigo,
            $fila->nombre,
            $fila->descripcion,
            $fila->precio,
            $fila->stock
        );
    }

    /**
     * Inserta un nuevo recambio en el inventario de la base de datos.
     *
     * @return bool True si la inserción fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function insertarRecambio(): bool {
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
    public function modificarRecambio(): bool {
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

    /**
     * Elimina un recambio de la base de datos filtrando por su clave primaria.
     *
     * @param int $id ID del recambio a eliminar.
     * @return bool True si se eliminó correctamente, false en caso contrario.
     * @throws PDOException Si falla la ejecución de la sentencia.
     */
    public static function borrarRecambioByPk($id): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM recambios WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}