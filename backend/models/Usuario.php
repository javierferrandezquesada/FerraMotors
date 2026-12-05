<?php
/**
 * Clase Usuario - Modelo de entidad para la gestión de la tabla 'usuarios'
 *
 * Permite realizar operaciones CRUD e interactúa con la base de datos
 * mediante PDO utilizando el patrón Singleton. Integra la gestión de tokens (auth_key).
 *
 * @author Javier Ferrández Quesada
 * @version 2.0
 */

require_once '../config/Conexion.php';

class Usuario {
    protected $id;
    protected $nombre;
    protected $email;
    protected $telefono;
    protected $contrasena;
    protected $rol;

    /**
     * Constructor de la clase Usuario.
     * Permite la instanciación flexible emulando polimorfismo mediante parámetros opcionales.
     *
     * @param int|null $id ID del usuario
     * @param string|null $nombre Nombre del usuario
     * @param string|null $email Email de acceso
     * @param string|null $telefono Teléfono
     * @param string|null $contrasena Contraseña (en texto plano antes de insertar o hash desde BD)
     * @param string|null $rol Rol asignado
     */
    public function __construct($id = null, $nombre = null, $email = null, $telefono = null, $contrasena = null, $rol = 'cliente') {
        $this->id = $id;
        $this->nombre = $nombre;
        $this->email = $email;
        $this->telefono = $telefono;
        $this->contrasena = $contrasena;
        $this->rol = $rol;
    }

    /**
     * Obtiene el ID del usuario.
     *
     * @return int|null ID del usuario.
     */
    public function getId() {
        return $this->id;
    }

    /**
     * Obtiene el nombre del usuario.
     *
     * @return string|null Nombre del usuario.
     */
    public function getNombre() {
        return $this->nombre;
    }

    /**
     * Obtiene el correo electrónico del usuario.
     *
     * @return string|null Correo electrónico.
     */
    public function getEmail() {
        return $this->email;
    }

    /**
     * Obtiene el teléfono de contacto del usuario.
     *
     * @return string|null Teléfono del usuario.
     */
    public function getTelefono() {
        return $this->telefono;
    }

    /**
     * Obtiene la contraseña cifrada (hash) del usuario.
     *
     * @return string|null Contraseña cifrada.
     */
    public function getContrasena() {
        return $this->contrasena;
    }

    /**
     * Obtiene el rol asignado al usuario en el sistema.
     *
     * @return string|null Rol del usuario.
     */
    public function getRol() {
        return $this->rol;
    }

    /**
     * Monta el WHERE del listado a partir de los filtros que le pasa el servicio web.
     * Se usa en contarUsuarios() y en obtenerUsuarios() para que los dos apliquen el mismo filtro.
     *
     * @param array $filtros 'buscar' (texto del buscador).
     * @return array ['where' => texto del WHERE, 'params' => valores de la sentencia preparada]
     */
    private static function montarFiltros(array $filtros): array {
        $where = "WHERE TRUE";
        $params = [];

        // Buscador: el texto puede estar en el nombre, el email o el rol
        if (!empty($filtros['buscar'])) {
            $where .= " AND (nombre LIKE :buscar OR email LIKE :buscar OR rol LIKE :buscar)";
            $params[':buscar'] = '%' . $filtros['buscar'] . '%';
        }

        return ['where' => $where, 'params' => $params];
    }

    /**
     * Cuenta cuántos usuarios cumplen los filtros (para calcular el número de páginas).
     *
     * @param array $filtros Mismos filtros que obtenerUsuarios().
     * @return int Número total de usuarios encontrados.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function contarUsuarios(array $filtros = []): int {
        $conexion = Conexion::getInstancia()->getConexion();
        $filtro = self::montarFiltros($filtros);

        $sql = "SELECT COUNT(*) FROM usuarios " . $filtro['where'];

        $stmt = $conexion->prepare($sql);
        $stmt->execute($filtro['params']);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Devuelve los usuarios que cumplen los filtros como objetos Usuario (sin contraseña).
     * Si $pagina es mayor que 0, devuelve solo los de esa página (LIMIT / OFFSET).
     *
     * @param array $filtros 'buscar' (texto del buscador).
     * @param int $pagina Página pedida (0 = todos, sin paginar).
     * @param int $porPagina Registros por página.
     * @return Usuario[] Array de instancias de Usuario.
     * @throws PDOException Si falla la consulta SQL.
     */
    public static function obtenerUsuarios(array $filtros = [], int $pagina = 0, int $porPagina = 5): array {
        $conexion = Conexion::getInstancia()->getConexion();
        $filtro = self::montarFiltros($filtros);

        $sql = "SELECT id, nombre, email, telefono, rol
                FROM usuarios
                " . $filtro['where'] . "
                ORDER BY id ASC";

        if ($pagina > 0) {
            $sql .= " LIMIT :limit OFFSET :offset";
        }

        $stmt = $conexion->prepare($sql);
        foreach ($filtro['params'] as $clave => $valor) {
            $stmt->bindValue($clave, $valor);
        }
        if ($pagina > 0) {
            $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', ($pagina - 1) * $porPagina, PDO::PARAM_INT);
        }
        $stmt->execute();

        $usuarios = [];
        while ($registroUsuario = $stmt->fetch(PDO::FETCH_OBJ)) {
            $usuarios[] = new Usuario(
                $registroUsuario->id,
                $registroUsuario->nombre,
                $registroUsuario->email,
                $registroUsuario->telefono,
                null,
                $registroUsuario->rol
            );
        }
        return $usuarios;
    }

    /**
     * Busca un usuario en la base de datos a partir de su correo electrónico.
     *
     * @param string|null $email Correo electrónico a consultar.
     * @return Usuario|null Instancia de Usuario con los datos encontrados o null si no existe.
     * @throws PDOException Si ocurre un error en la consulta.
     */
    public static function buscarPorEmail(?string $email): ?Usuario {
        if (empty($email)) {
            return null;
        }

        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT * FROM usuarios WHERE email = :email LIMIT 1";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':email' => $email]);
        $registroUsuario = $stmt->fetch(PDO::FETCH_OBJ);

        if (!$registroUsuario) {
            return null;
        }

        return new Usuario(
            $registroUsuario->id,
            $registroUsuario->nombre,
            $registroUsuario->email,
            $registroUsuario->telefono,
            $registroUsuario->contrasena,
            $registroUsuario->rol
        );
    }

    /**
     * Valida si un token (auth_key) existe y no ha expirado, devolviendo el objeto Usuario asociado.
     *
     * @param string|null $token Token de autorización recibido.
     * @return Usuario|null Instancia de Usuario autenticado o null si el token es inválido/expirado.
     * @throws PDOException Si ocurre un error en la consulta SQL.
     */
    public static function getUsuarioByToken(?string $token): ?Usuario {
        if (empty($token)) {
            return null;
        }

        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT id, nombre, email, telefono, rol
                FROM usuarios
                WHERE auth_key = :token
                  AND (auth_key_expiracion IS NULL OR auth_key_expiracion > NOW())
                LIMIT 1";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':token' => $token]);
        $registroUsuario = $stmt->fetch(PDO::FETCH_OBJ);

        if (!$registroUsuario) {
            return null;
        }

        return new Usuario(
            $registroUsuario->id,
            $registroUsuario->nombre,
            $registroUsuario->email,
            $registroUsuario->telefono,
            null,
            $registroUsuario->rol
        );
    }

    /**
     * Genera un token (auth_key) único mediante un HASH (SHA-256) compuesto por
     * la fecha actual, una clave secreta (passphrase/salt) y el ID del usuario.
     *
     * @param int $idUsuario ID del usuario en la base de datos.
     * @return string Token único generado en formato Hash (SHA-256).
     * @throws PDOException Si falla la actualización en la base de datos.
     */
    public static function generarYGuardarToken($idUsuario): string {
        $conexion = Conexion::getInstancia()->getConexion();

        $passphraseSalt = "FerraMotors_SecretKey_2024_SaltKey";
        $fechaActual = date('Y-m-d H:i:s');
        $cadenaBase = $fechaActual . $passphraseSalt . $idUsuario;
        $token = hash('sha256', $cadenaBase);
        $expiracion = date('Y-m-d H:i:s', strtotime('+24 hours'));

        $sql = "UPDATE usuarios
                SET auth_key = :token,
                    auth_key_expiracion = :expiracion
                WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([
            ':token'      => $token,
            ':expiracion' => $expiracion,
            ':id'         => $idUsuario
        ]);

        return $token;
    }

    /**
     * Invalida el token auth_key de la base de datos para realizar la salida del sistema (Logout).
     *
     * @param string|null $token Token de sesión a eliminar.
     * @return bool True si se invalidó correctamente, false en caso contrario.
     * @throws PDOException Si ocurre un error en la ejecución SQL.
     */
    public static function cerrarSesionByToken(?string $token): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "UPDATE usuarios SET auth_key = NULL, auth_key_expiracion = NULL WHERE auth_key = :token";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':token' => $token]);
    }

    /**
     * Elimina un usuario de la base de datos filtrando por su clave primaria.
     *
     * @param int $id ID del usuario a eliminar.
     * @return bool True si se eliminó correctamente, false en caso contrario.
     * @throws PDOException Si falla la ejecución de la sentencia.
     */
    public static function borrarUsuarioByPk($id): bool {
        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "DELETE FROM usuarios WHERE id = :id";
        $stmt = $conexion->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Inserta un nuevo usuario en la base de datos.
     * Cifra automáticamente la contraseña utilizando el algoritmo Bcrypt (`password_hash`).
     *
     * @return bool True si la inserción fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function insertarUsuario(): bool {
        $conexion = Conexion::getInstancia()->getConexion();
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
     * Actualiza los datos de un usuario existente en la base de datos.
     *
     * @return bool True si la modificación fue exitosa, false en caso contrario.
     * @throws PDOException Si ocurre un error en la base de datos.
     */
    public function modificarUsuario(): bool {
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

    /**
     * Busca un usuario en la base de datos por su identificador único.
     *
     * @param int|string|null $id ID del usuario a consultar.
     * @return Usuario|null Instancia de Usuario encontrada o null si no existe.
     * @throws PDOException Si ocurre un error en la consulta SQL.
     */
    public static function obtenerUsuarioById($id): ?Usuario {
        if (empty($id)) {
            return null;
        }

        $conexion = Conexion::getInstancia()->getConexion();
        $sql = "SELECT id, nombre, email, telefono, rol FROM usuarios WHERE id = :id LIMIT 1";
        $stmt = $conexion->prepare($sql);
        $stmt->execute([':id' => $id]);
        $registroUsuario = $stmt->fetch(PDO::FETCH_OBJ);

        if (!$registroUsuario) {
            return null;
        }

        return new Usuario(
            $registroUsuario->id,
            $registroUsuario->nombre,
            $registroUsuario->email,
            $registroUsuario->telefono,
            null,
            $registroUsuario->rol
        );
    }

    /**
     * Actualiza los datos básicos y el rol de un usuario dentro de una transacción,
     * sincronizando su perfil en 'clientes' o 'mecanicos' y eliminando perfiles incompatibles.
     *
     * @param string $nuevoRol Rol destino ('cliente', 'mecanico', 'oficina' o 'administrador').
     * @param string|null $dniCliente DNI a asignar si el rol destino es 'cliente'.
     * @param string $especialidadMecanico Especialidad por defecto si el rol destino es 'mecanico'.
     * @return bool True si la transacción se completó correctamente.
     * @throws Exception Si ocurre un error durante la actualización o la transacción.
     */
    public function actualizarDatosYRol(string $nuevoRol, ?string $dniCliente = null, string $especialidadMecanico = 'Mecánica General'): bool {
        $conexion = Conexion::getInstancia()->getConexion();

        try {
            // Transacción para evitar dejar datos a medias si falla algún paso
            $conexion->beginTransaction();

            $sqlUpdate = "UPDATE usuarios
                          SET nombre = :nombre,
                              email = :email,
                              telefono = :telefono,
                              rol = :rol
                          WHERE id = :id";
            $stmtUpdate = $conexion->prepare($sqlUpdate);
            $stmtUpdate->execute([
                ':id'       => $this->id,
                ':nombre'   => $this->nombre,
                ':email'    => $this->email,
                ':telefono' => $this->telefono,
                ':rol'      => $nuevoRol
            ]);

            if ($nuevoRol === 'cliente') {
                $conexion->prepare("DELETE FROM mecanicos WHERE usuario_id = :uid")
                         ->execute([':uid' => $this->id]);

                $stmtCli = $conexion->prepare("SELECT id FROM clientes WHERE usuario_id = :uid LIMIT 1");
                $stmtCli->execute([':uid' => $this->id]);
                if (!$stmtCli->fetch()) {
                    $dniFinal = !empty($dniCliente) ? trim($dniCliente) : ('SIN-DNI-' . $this->id);
                    $conexion->prepare("INSERT INTO clientes (usuario_id, dni) VALUES (:uid, :dni)")
                             ->execute([':uid' => $this->id, ':dni' => $dniFinal]);
                }
            } else if ($nuevoRol === 'mecanico') {
                $conexion->prepare("DELETE FROM clientes WHERE usuario_id = :uid")
                         ->execute([':uid' => $this->id]);

                $stmtMec = $conexion->prepare("SELECT id FROM mecanicos WHERE usuario_id = :uid LIMIT 1");
                $stmtMec->execute([':uid' => $this->id]);
                if (!$stmtMec->fetch()) {
                    $conexion->prepare("INSERT INTO mecanicos (usuario_id, especialidad) VALUES (:uid, :esp)")
                             ->execute([':uid' => $this->id, ':esp' => $especialidadMecanico]);
                }
            } else {
                $conexion->prepare("DELETE FROM clientes WHERE usuario_id = :uid")
                         ->execute([':uid' => $this->id]);
                $conexion->prepare("DELETE FROM mecanicos WHERE usuario_id = :uid")
                         ->execute([':uid' => $this->id]);
            }

            $this->rol = $nuevoRol;
            $conexion->commit();
            return true;
        } catch (Exception $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Inserta el usuario y, según su rol, su perfil en 'clientes' o 'mecanicos', todo en una transacción.
     * Lo usan el registro público (auth_sw.php) y el alta de usuarios del administrador (usuarios_sw.php).
     *
     * @param string $dni DNI si el rol es 'cliente' (si llega vacío se pone 'SIN-DNI-id').
     * @param string $especialidad Especialidad si el rol es 'mecanico'.
     * @return int ID del nuevo usuario.
     * @throws Exception Si falla algún paso (se deshace todo con rollBack).
     */
    public function insertarUsuarioConPerfil(string $dni = '', string $especialidad = 'Mecánica General'): int {
        $conexion = Conexion::getInstancia()->getConexion();

        try {
            $conexion->beginTransaction();

            $this->insertarUsuario();
            $nuevoId = (int)$conexion->lastInsertId();
            $this->id = $nuevoId;

            if ($this->rol === 'cliente') {
                $dniFinal = $dni !== '' ? $dni : ('SIN-DNI-' . $nuevoId);
                $nuevoCliente = new Cliente(null, $nuevoId, $dniFinal);
                $nuevoCliente->insertarCliente();
            } else if ($this->rol === 'mecanico') {
                $nuevoMecanico = new Mecanico(null, $nuevoId, $especialidad);
                $nuevoMecanico->insertarMecanico();
            }

            $conexion->commit();
            return $nuevoId;
        } catch (Exception $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cambia el nombre y el teléfono del usuario y, si es cliente, su DNI, en una transacción.
     * El objeto debe venir de buscarPorEmail() para conservar la contraseña cifrada y el rol.
     *
     * @param string $nombre Nuevo nombre.
     * @param string $telefono Nuevo teléfono.
     * @param string $dni Nuevo DNI (solo se usa si es cliente).
     * @throws Exception Si falla algún paso (se deshace todo con rollBack).
     */
    public function actualizarPerfil(string $nombre, string $telefono, string $dni): void {
        $conexion = Conexion::getInstancia()->getConexion();

        try {
            $conexion->beginTransaction();

            $this->nombre = $nombre;
            $this->telefono = $telefono;
            $this->modificarUsuario();

            if ($this->rol === 'cliente') {
                $cliente = Cliente::getClienteByUsuarioId($this->id);
                if ($cliente) {
                    $clienteModificado = new Cliente($cliente->getClienteId(), $this->id, $dni);
                    $clienteModificado->modificarCliente();
                }
            }

            $conexion->commit();
        } catch (Exception $e) {
            if ($conexion->inTransaction()) {
                $conexion->rollBack();
            }
            throw $e;
        }
    }
}
