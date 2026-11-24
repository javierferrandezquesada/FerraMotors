<?php
/**
 * Clase Factura - Modelo de entidad para la gestión de la tabla 'facturas'
 * 
 * Administra el cálculo automático, emisión y control de cobro de las facturas
 * generadas a partir de las intervenciones completadas en el taller.
 * 
 * @author Javier Ferrández Quesada
 * @version 2.0
 */

require_once '../config/Conexion.php';
require_once 'Cita.php';

class Factura {
    public const PRECIO_HORA_MANO_OBRA = 45.00;
    public const IVA_DEFECTO = 21.00;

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
     * @param string|null $fecha Fecha de emisión en formato SQL
     * @param float|null $subtotal Importe base sin impuestos
     * @param float|null $iva Porcentaje de IVA aplicable (por defecto 21.00)
     * @param float|null $total Importe total con IVA incluido
     * @param string|null $estado_pago Estado del pago ('pendiente', 'pagado', 'anulado')
     */
    public function __construct($id = null, $cita_id = null, $fecha = null, $subtotal = null, $iva = self::IVA_DEFECTO, $total = null, $estado_pago = 'pendiente') {
        $this->id = $id;
        $this->cita_id = $cita_id;
        $this->fecha = $fecha ?? date('Y-m-d H:i:s');
        $this->subtotal = $subtotal;
        $this->iva = $iva;
        $this->total = $total;
        $this->estado_pago = $estado_pago;
    }

    /**
     * Obtiene el ID de la factura.
     *
     * @return int|null ID de la factura.
     */
    public function getId() {
        return $this->id;
    }

    /**
     * Obtiene el ID de la cita facturada.
     *
     * @return int|null ID de la cita.
     */
    public function getCitaId() {
        return $this->cita_id;
    }

    /**
     * Obtiene la fecha y hora de emisión de la factura.
     *
     * @return string|null Fecha de emisión.
     */
    public function getFecha() {
        return $this->fecha;
    }

    /**
     * Obtiene la base imponible (subtotal) de la factura.
     *
     * @return float|null Subtotal sin IVA.
     */
    public function getSubtotal() {
        return $this->subtotal;
    }

    /**
     * Obtiene el porcentaje de IVA aplicado.
     *
     * @return float|null Porcentaje de IVA.
     */
    public function getIva() {
        return $this->iva;
    }

    /**
     * Obtiene el importe total de la factura.
     *
     * @return float|null Total con IVA.
     */
    public function getTotal() {
        return $this->total;
    }

    /**
     * Obtiene el estado de pago actual.
     *
     * @return string|null Estado de pago ('pendiente', 'pagado', 'anulado').
     */
    public function getEstadoPago() {
        return $this->estado_pago;
    }

    /**
     * Actualiza el estado de pago de la factura.
     *
     * @param string $estado_pago Nuevo estado ('pendiente', 'pagado', 'anulado').
     * @return void
     */
    public function setEstadoPago($estado_pago) {
        $this->estado_pago = $estado_pago;
    }

    /**
     * Devuelve un listado de objetos Factura filtrados dinámicamente mediante WHERE TRUE.
     *
     * @param array $filtros Filtros opcionales ('id', 'cita_id', 'cliente_id', 'estado_pago').
     * @return Factura[] Array de instancias de Factura.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerFacturas(array $filtros = []): array {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT f.* 
                FROM facturas f 
                INNER JOIN citas c ON f.cita_id = c.id 
                INNER JOIN vehiculos v ON c.vehiculo_id = v.id 
                WHERE TRUE";
        $parametros = [];

        if (!empty($filtros['id'])) {
            $sql .= " AND f.id = :id";
            $parametros[':id'] = $filtros['id'];
        }

        if (!empty($filtros['cita_id'])) {
            $sql .= " AND f.cita_id = :cita_id";
            $parametros[':cita_id'] = $filtros['cita_id'];
        }

        if (!empty($filtros['cliente_id'])) {
            $sql .= " AND v.cliente_id = :cliente_id";
            $parametros[':cliente_id'] = $filtros['cliente_id'];
        }

        if (!empty($filtros['estado_pago'])) {
            $sql .= " AND f.estado_pago = :estado_pago";
            $parametros[':estado_pago'] = $filtros['estado_pago'];
        }

        $sql .= " ORDER BY f.fecha DESC, f.id DESC";

        $stmt = $conexion->prepare($sql);
        $stmt->execute($parametros);
        $filas = $stmt->fetchAll(PDO::FETCH_OBJ);

        $facturas = [];
        foreach ($filas as $fila) {
            $facturas[] = new Factura(
                $fila->id,
                $fila->cita_id,
                $fila->fecha,
                $fila->subtotal,
                $fila->iva,
                $fila->total,
                $fila->estado_pago
            );
        }

        return $facturas;
    }

    /**
     * Busca una factura en la base de datos por su clave primaria.
     *
     * @param int $id ID de la factura.
     * @return Factura|null Instancia de Factura o null si no existe.
     * @throws PDOException Si ocurre un error en la consulta SQL.
     */
    public static function obtenerFacturaById($id): ?Factura {
        if (empty($id)) {
            return null;
        }

        $resultados = self::obtenerFacturas(['id' => $id]);
        return $resultados[0] ?? null;
    }

    /**
     * Busca si existe una factura emitida para una cita concreta.
     *
     * @param int $citaId ID de la cita.
     * @return Factura|null Instancia de Factura si existe o null si aún no está facturada.
     * @throws PDOException Si ocurre un error en la consulta SQL.
     */
    public static function buscarPorCitaId($citaId): ?Factura {
        if (empty($citaId)) {
            return null;
        }

        $resultados = self::obtenerFacturas(['cita_id' => $citaId]);
        return $resultados[0] ?? null;
    }

    /**
     * Calcula automáticamente los importes de mano de obra, recambios, subtotal,
     * cuota de IVA y total para una cita concreta.
     *
     * @param int $citaId ID de la cita a calcular.
     * @param float $porcentajeIva Porcentaje de IVA aplicable (por defecto 21.00).
     * @return array Desglose económico completo de la intervención.
     * @throws Exception Si la cita no existe.
     */
    public static function calcularImportesCita(int $citaId, float $porcentajeIva = self::IVA_DEFECTO): array {
        $citas = Cita::obtenerCitas(['id' => $citaId]);

        if (empty($citas)) {
            throw new Exception('La cita indicada no existe.');
        }

        $cita = $citas[0];
        $horasTrabajo = round((float)$cita->getHorasTrabajo(), 2);
        $importeManoObra = round($horasTrabajo * self::PRECIO_HORA_MANO_OBRA, 2);

        $lineasRecambios = Cita::obtenerRecambiosCita($citaId);
        $importeRecambios = 0.00;

        foreach ($lineasRecambios as $linea) {
            $importeRecambios += (float)$linea['subtotal'];
        }
        $importeRecambios = round($importeRecambios, 2);

        $subtotal = round($importeManoObra + $importeRecambios, 2);
        $cuotaIva = round($subtotal * ($porcentajeIva / 100), 2);
        $total = round($subtotal + $cuotaIva, 2);

        return [
            'cita_id'           => (int)$cita->getId(),
            'estado_cita'       => $cita->getEstado(),
            'horas_trabajo'     => $horasTrabajo,
            'precio_hora'       => self::PRECIO_HORA_MANO_OBRA,
            'importe_mano_obra' => $importeManoObra,
            'lineas_recambios'  => $lineasRecambios,
            'importe_recambios' => $importeRecambios,
            'subtotal'          => $subtotal,
            'iva'               => round($porcentajeIva, 2),
            'cuota_iva'         => $cuotaIva,
            'total'             => $total
        ];
    }

    /**
     * Genera y persiste una nueva factura a partir de una cita completada,
     * calculando automáticamente todos sus importes.
     *
     * @param int $citaId ID de la cita completada.
     * @param string $estadoPago Estado inicial de pago ('pendiente' o 'pagado').
     * @return Factura Instancia de la factura recién creada.
     * @throws Exception Si la cita no está completada, ya tiene factura o su importe es 0.
     */
    public static function generarDesdeCita(int $citaId, string $estadoPago = 'pendiente'): Factura {
        if (self::buscarPorCitaId($citaId) !== null) {
            throw new Exception('Esta intervención ya dispone de una factura emitida.');
        }

        $calculo = self::calcularImportesCita($citaId, self::IVA_DEFECTO);

        if ($calculo['estado_cita'] !== 'completada') {
            throw new Exception('Solo se pueden facturar intervenciones en estado "Completada".');
        }

        if ($calculo['subtotal'] <= 0) {
            throw new Exception('No se puede emitir una factura con importe 0,00 €. El mecánico debe imputar horas o recambios primero.');
        }

        $conexion = Conexion::getInstancia()->getConexion();
        $fechaEmision = date('Y-m-d H:i:s');

        $nuevaFactura = new Factura(
            null,
            $citaId,
            $fechaEmision,
            $calculo['subtotal'],
            $calculo['iva'],
            $calculo['total'],
            $estadoPago
        );

        $nuevaFactura->insertarFactura();
        $nuevaFactura->id = (int)$conexion->lastInsertId();

        return $nuevaFactura;
    }

    /**
     * Obtiene el desglose completo de una factura incluyendo datos del cliente,
     * vehículo, intervención, mano de obra y piezas consumidas.
     *
     * @param int $facturaId ID de la factura.
     * @return array|null Array asociativo con toda la información para vista/impresión o null si no existe.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerDetalleFactura(int $facturaId): ?array {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT f.id,
                       f.cita_id,
                       f.fecha,
                       f.subtotal,
                       f.iva,
                       f.total,
                       f.estado_pago,
                       c.fecha_hora AS fecha_cita,
                       c.motivo,
                       c.horas_trabajo,
                       v.matricula,
                       v.marca,
                       v.modelo,
                       v.anio,
                       v.tipo AS tipo_vehiculo,
                       cl.id AS cliente_id,
                       cl.dni AS cliente_dni,
                       u_cli.nombre AS cliente_nombre,
                       u_cli.email AS cliente_email,
                       u_cli.telefono AS cliente_telefono,
                       u_mec.nombre AS mecanico_nombre,
                       m.especialidad AS mecanico_especialidad
                FROM facturas f
                INNER JOIN citas c ON f.cita_id = c.id
                INNER JOIN vehiculos v ON c.vehiculo_id = v.id
                INNER JOIN clientes cl ON v.cliente_id = cl.id
                INNER JOIN usuarios u_cli ON cl.usuario_id = u_cli.id
                LEFT JOIN mecanicos m ON c.mecanico_id = m.id
                LEFT JOIN usuarios u_mec ON m.usuario_id = u_mec.id
                WHERE f.id = :id
                LIMIT 1";

        $stmt = $conexion->prepare($sql);
        $stmt->execute([':id' => $facturaId]);
        $fila = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$fila) {
            return null;
        }

        $horasTrabajo = round((float)$fila['horas_trabajo'], 2);
        $importeManoObra = round($horasTrabajo * self::PRECIO_HORA_MANO_OBRA, 2);
        $lineasRecambios = Cita::obtenerRecambiosCita((int)$fila['cita_id']);

        $importeRecambios = 0.00;
        foreach ($lineasRecambios as $linea) {
            $importeRecambios += (float)$linea['subtotal'];
        }
        $importeRecambios = round($importeRecambios, 2);

        $subtotal = round((float)$fila['subtotal'], 2);
        $iva = round((float)$fila['iva'], 2);
        $total = round((float)$fila['total'], 2);
        $cuotaIva = round($total - $subtotal, 2);
        $anioFactura = date('Y', strtotime($fila['fecha']));

        return [
            'id'                    => (int)$fila['id'],
            'numero_factura'        => sprintf('FAC-%s-%04d', $anioFactura, $fila['id']),
            'cita_id'               => (int)$fila['cita_id'],
            'fecha'                 => $fila['fecha'],
            'fecha_cita'            => $fila['fecha_cita'],
            'motivo'                => $fila['motivo'],
            'cliente_id'            => (int)$fila['cliente_id'],
            'cliente_nombre'        => $fila['cliente_nombre'],
            'cliente_dni'           => $fila['cliente_dni'],
            'cliente_email'         => $fila['cliente_email'],
            'cliente_telefono'      => $fila['cliente_telefono'],
            'vehiculo'              => $fila['marca'] . ' ' . $fila['modelo'],
            'matricula'             => $fila['matricula'],
            'vehiculo_anio'         => $fila['anio'],
            'vehiculo_tipo'         => $fila['tipo_vehiculo'],
            'mecanico_nombre'       => $fila['mecanico_nombre'] ?? 'No asignado',
            'mecanico_especialidad' => $fila['mecanico_especialidad'] ?? '-',
            'horas_trabajo'         => $horasTrabajo,
            'precio_hora'           => self::PRECIO_HORA_MANO_OBRA,
            'importe_mano_obra'     => $importeManoObra,
            'lineas_recambios'      => $lineasRecambios,
            'importe_recambios'     => $importeRecambios,
            'subtotal'              => $subtotal,
            'iva'                   => $iva,
            'cuota_iva'             => $cuotaIva,
            'total'                 => $total,
            'estado_pago'           => $fila['estado_pago']
        ];
    }

    /**
     * Inserta una nueva factura en la base de datos.
     *
     * @return bool True si la inserción fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function insertarFactura(): bool {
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
    public function modificarFactura(): bool {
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

    /**
     * Elimina una factura de la base de datos filtrando por su clave primaria.
     *
     * @param int $id ID de la factura a eliminar.
     * @return bool True si se eliminó correctamente, false en caso contrario.
     * @throws PDOException Si falla la ejecución de la sentencia.
     */
    public static function borrarFacturaByPk($id): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM facturas WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}