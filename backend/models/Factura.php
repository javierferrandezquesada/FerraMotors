<?php
/**
 * Clase Factura - Modelo de entidad para la gestión de la tabla 'facturas'
 * 
 * Administra el registro y cobro de facturas generadas tras las reparaciones.
 * 
 * @author Javier Ferrández Quesada
 * @version 1.1
 */

require_once '../config/Conexion.php';

class Factura {
    private $id;
    private $cita_id;
    private $fecha;
    private $subtotal;
    private $iva;
    private $total;
    private $estado_pago;

    /**
     * Constructor de la clase Factura.
     * Permite la instanciación flexible con parámetros opcionales.
     *
     * @param int|null $id ID de la factura
     * @param int|null $cita_id ID de la cita asociada
     * @param string|null $fecha Fecha de emisión
     * @param float|null $subtotal Subtotal sin impuestos
     * @param float|null $iva Porcentaje de IVA aplicable
     * @param float|null $total Total a pagar
     * @param string|null $estado_pago Estado del pago ('pendiente', 'pagado', 'anulado')
     */
    public function __construct($id = null, $cita_id = null, $fecha = null, $subtotal = null, $iva = 21.00, $total = null, $estado_pago = 'pendiente') {
        $this->id = $id;
        $this->cita_id = $cita_id;
        $this->fecha = $fecha;
        $this->subtotal = $subtotal;
        $this->iva = $iva;
        $this->total = $total;
        $this->estado_pago = $estado_pago;
    }

    /**
     * Devuelve un array asociativo con todas las facturas registradas en la base de datos.
     *
     * @return array Listado completo de facturas.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerFacturas() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT * FROM facturas";
        $stmt = $conexion->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Elimina una factura de la base de datos filtrando por su clave primaria.
     *
     * @param int $id ID de la factura a eliminar.
     * @return bool True si se eliminó correctamente, false en caso contrario.
     * @throws PDOException Si falla la ejecución de la sentencia.
     */
    public static function borrarFacturaByPk($id) {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM facturas WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Inserta una nueva factura en la base de datos.
     *
     * @return bool True si la inserción fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function insertarFactura() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "INSERT INTO facturas (cita_id, fecha, subtotal, iva, total, estado_pago) 
                VALUES (:cita_id, :fecha, :subtotal, :iva, :total, :estado_pago)";

        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':cita_id'     => $this->cita_id,
            ':fecha'       => $this->fecha,
            ':subtotal'    => $this->subtotal,
            ':iva'         => $this->iva,
            ':total'       => $this->total,
            ':estado_pago' => $this->estado_pago
        ]);
    }

    /**
     * Actualiza los datos de una factura existente.
     *
     * @return bool True si la modificación fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function modificarFactura() {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "UPDATE facturas 
                SET cita_id = :cita_id, 
                    fecha = :fecha, 
                    subtotal = :subtotal, 
                    iva = :iva, 
                    total = :total, 
                    estado_pago = :estado_pago 
                WHERE id = :id";

        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':id'          => $this->id,
            ':cita_id'     => $this->cita_id,
            ':fecha'       => $this->fecha,
            ':subtotal'    => $this->subtotal,
            ':iva'         => $this->iva,
            ':total'       => $this->total,
            ':estado_pago' => $this->estado_pago
        ]);
    }
}