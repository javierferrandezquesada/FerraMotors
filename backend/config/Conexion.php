<?php

class Conexion {
    private static ?Conexion $instancia = null;
    private ?PDO $conexion = null;
    
    private string $host;
    private string $dbname;
    private string $user;
    private string $pass;
    private string $charset;

    private function __construct() {
        $env = parse_ini_file('../../.env');

        $this->host = $env['DB_HOST'];
        $this->dbname = $env['DB_NAME'];
        $this->user = $env['DB_USER'];
        $this->pass = $env['DB_PASS'];
        $this->charset = $env['DB_CHARSET'];

        $dsn = "mysql:host={$this->host};dbname={$this->dbname};charset={$this->charset}";
        try {
            $this->conexion = new PDO($dsn, $this->user, $this->pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            throw new PDOException("Error de conexión: " . $e->getMessage());
        }
    }

    private function __clone() {}

    public static function getInstancia(): Conexion {
        if (self::$instancia === null) {
            self::$instancia = new self();
        }
        return self::$instancia;
    }

    public function getConexion(): ?PDO {
        return $this->conexion;
    }
}