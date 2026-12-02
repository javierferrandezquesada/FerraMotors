<?php
/**
 * Clase Factura - Modelo de entidad para la gestión de la tabla 'facturas'
 *
 * Administra el cálculo automático, emisión y control de cobro de las facturas
 * generadas a partir de las intervenciones completadas en el taller.
 *
 * @author Javier Ferrández Quesada
 * @version 2.1
 */

require_once '../config/Conexion.php';
require_once 'Cita.php';
require_once 'Vehiculo.php';
require_once 'Cliente.php';
require_once 'Mecanico.php';

class Factura {
    public const PRECIO_HORA_MANO_OBRA = 35.00;
    public const IVA_DEFECTO = 21.00;

    private $id;
    private $cita_id;
    private ?Cita $cita;
    private $fecha;
    private $subtotal;
    private $iva;
    private $total;
    private $estado_pago;

    /**
     * Constructor de la clase Factura.
     * Permite instanciar con ID o con un objeto Cita ya cargado.
     *
     * @param int|null $id ID de la factura
     * @param int|null $cita_id ID de la cita asociada
     * @param string|null $fecha Fecha de emisión en formato SQL
     * @param float|null $subtotal Importe base sin impuestos
     * @param float|null $iva Porcentaje de IVA aplicable (por defecto 21.00)
     * @param float|null $total Importe total con IVA incluido
     * @param string|null $estado_pago Estado del pago ('pendiente', 'pagado', 'anulado')
     * @param Cita|null $cita Instancia de Cita asociada
     */
    public function __construct(
        $id = null,
        $cita_id = null,
        $fecha = null,
        $subtotal = null,
        $iva = self::IVA_DEFECTO,
        $total = null,
        $estado_pago = 'pendiente',
        ?Cita $cita = null
    ) {
        $this->id = $id;
        $this->cita = $cita;
        $this->cita_id = $cita?->getId() ?? $cita_id;
        $this->fecha = $fecha ?? date('Y-m-d H:i:s');
        $this->subtotal = $subtotal;
        $this->iva = $iva;
        $this->total = $total;
        $this->estado_pago = $estado_pago;
    }

    public function getId() {
        return $this->id;
    }

    public function getCitaId() {
        return $this->cita?->getId() ?? $this->cita_id;
    }

    /**
     * Devuelve el objeto Cita asociado cargándolo si aún no está en memoria.
     *
     * @return Cita|null
     */
    public function getCita(): ?Cita {
        $citaId = $this->getCitaId();
        if ($this->cita === null && !empty($citaId)) {
            $citas = Cita::obtenerCitas(['id' => $citaId]);
            $this->cita = $citas[0] ?? null;
        }
        return $this->cita;
    }

    /**
     * Asigna el objeto Cita y sincroniza su ID.
     *
     * @param Cita|null $cita
     * @return void
     */
    public function setCita(?Cita $cita): void {
        $this->cita = $cita;
        $this->cita_id = $cita?->getId();
    }

    public function getFecha() {
        return $this->fecha;
    }

    public function getSubtotal() {
        return $this->subtotal;
    }

    public function getIva() {
        return $this->iva;
    }

    public function getTotal() {
        return $this->total;
    }

    public function getEstadoPago() {
        return $this->estado_pago;
    }

    public function setEstadoPago($estado_pago) {
        $this->estado_pago = $estado_pago;
    }

    /**
     * Devuelve un listado de objetos Factura filtrados dinámicamente mediante WHERE TRUE.
     *
     * @param array $filtros Filtros opcionales ('id', 'cita_id', 'cliente_id', 'estado_pago').
     * @return Factura[]
     * @throws PDOException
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

    public static function obtenerFacturaById($id): ?Factura {
        if (empty($id)) {
            return null;
        }
        $resultados = self::obtenerFacturas(['id' => $id]);
        return $resultados[0] ?? null;
    }

    public static function buscarPorCitaId($citaId): ?Factura {
        if (empty($citaId)) {
            return null;
        }
        $resultados = self::obtenerFacturas(['cita_id' => $citaId]);
        return $resultados[0] ?? null;
    }

    /**
     * Calcula mano de obra, recambios, subtotal, IVA y total de una cita.
     *
     * @param int $citaId
     * @param float $porcentajeIva
     * @return array
     * @throws Exception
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
     * Genera y guarda una factura a partir de una cita completada.
     *
     * @param int $citaId
     * @param string $estadoPago
     * @return Factura
     * @throws Exception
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
        $nuevaFactura = new Factura(
            null,
            $citaId,
            date('Y-m-d H:i:s'),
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
     * Construye el detalle de la factura apoyándose en Cita, Vehiculo, Cliente y Mecanico.
     *
     * @param int $facturaId
     * @return array|null
     * @throws Exception
     */
    public static function obtenerDetalleFactura(int $facturaId): ?array {
        $factura = self::obtenerFacturaById($facturaId);
        if (!$factura) {
            return null;
        }

        $cita = $factura->getCita();
        $vehiculo = $cita?->getVehiculo();
        $cliente = $vehiculo?->getCliente();
        $mecanico = $cita?->getMecanico();
        $calculo = self::calcularImportesCita((int)$factura->getCitaId(), (float)$factura->getIva());

        return [
            'id'             => (int)$factura->getId(),
            'numero_factura' => sprintf('FAC-%s-%04d', date('Y', strtotime((string)$factura->getFecha())), $factura->getId()),
            'fecha'          => $factura->getFecha(),
            'estado_pago'    => $factura->getEstadoPago(),
            'cliente_id'     => $cliente?->getClienteId(),
            'cliente_nombre' => $cliente?->getNombre() ?? 'N/D',
            'cliente_dni'    => $cliente?->getDni() ?? '-',
            'cliente_telefono' => $cliente?->getTelefono() ?? '-',
            'cliente_email'  => $cliente?->getEmail() ?? '-',
            'vehiculo'       => $vehiculo ? ($vehiculo->getMarca() . ' ' . $vehiculo->getModelo()) : 'Vehículo',
            'vehiculo_tipo'  => $vehiculo?->getTipo() ?? '-',
            'vehiculo_anio'  => $vehiculo?->getAnio() ?? '-',
            'matricula'      => $vehiculo?->getMatricula() ?? '-',
            'motivo'         => $cita?->getMotivo(),
            'mecanico'       => $mecanico?->getNombre() ?? 'No asignado',
            'mecanico_nombre' => $mecanico?->getNombre() ?? 'No asignado',
            'calculo'        => $calculo
        ];
    }

    public function insertarFactura(): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "INSERT INTO facturas (cita_id, fecha, subtotal, iva, total, estado_pago)
                VALUES (:cita_id, :fecha, :subtotal, :iva, :total, :estado_pago)";

        $stmt = $conexion->prepare($sql);
        return $stmt->execute([
            ':cita_id'     => $this->getCitaId(),
            ':fecha'       => $this->fecha,
            ':subtotal'    => $this->subtotal,
            ':iva'         => $this->iva,
            ':total'       => $this->total,
            ':estado_pago' => $this->estado_pago
        ]);
    }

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
            ':cita_id'     => $this->getCitaId(),
            ':fecha'       => $this->fecha,
            ':subtotal'    => $this->subtotal,
            ':iva'         => $this->iva,
            ':total'       => $this->total,
            ':estado_pago' => $this->estado_pago
        ]);
    }

    public static function borrarFacturaByPk($id): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM facturas WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
}