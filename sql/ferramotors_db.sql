-- ============================================================================
-- SCRIPT SQL: Base de Datos FerraMotors
-- Motor: MySQL / MariaDB
-- Descripción: Creación de tablas e integridad referencial basada en el modelo EER
-- ============================================================================

CREATE DATABASE IF NOT EXISTS ferramotors 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE ferramotors;

-- Deshabilitar la verificación de claves foráneas temporalmente para asegurar una ejecución limpia
SET FOREIGN_KEY_CHECKS = 0;

-- Borrado previo de tablas (en orden inverso de dependencia)
DROP TABLE IF EXISTS facturas;
DROP TABLE IF EXISTS citas_recambios;
DROP TABLE IF EXISTS recambios;
DROP TABLE IF EXISTS citas;
DROP TABLE IF EXISTS vehiculos;
DROP TABLE IF EXISTS mecanicos;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS usuarios;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 1. TABLA: usuarios
-- Propósito: Autenticación centralizada y datos comunes para todos los roles
-- ============================================================================
CREATE TABLE usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    telefono VARCHAR(20) NOT NULL,
    contrasena VARCHAR(255) NOT NULL, -- Almancenamiento del hash generado con Bcrypt
    rol ENUM('cliente', 'mecanico', 'administrador', 'oficina') NOT NULL DEFAULT 'cliente',
    auth_key VARCHAR(255) NULL, -- Token único de sesión activa
    auth_key_expiracion DATETIME NULL, -- Fecha y hora de caducidad del token
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================================
-- 2. TABLA: clientes
-- Propósito: Perfil específico de clientes (relación 1:1 con usuarios)
-- ============================================================================
CREATE TABLE clientes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL UNIQUE,
    dni VARCHAR(12) NOT NULL UNIQUE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================================
-- 3. TABLA: mecanicos
-- Propósito: Perfil específico de mecánicos (relación 1:1 con usuarios)
-- ============================================================================
CREATE TABLE mecanicos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL UNIQUE,
    especialidad VARCHAR(100) NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================================
-- 4. TABLA: vehiculos
-- Propósito: Gestión de los vehículos pertenecientes a los clientes (Relación Poseer)
-- ============================================================================
CREATE TABLE vehiculos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT UNSIGNED NOT NULL,
    matricula VARCHAR(15) NOT NULL UNIQUE,
    marca VARCHAR(50) NOT NULL,
    modelo VARCHAR(50) NOT NULL,
    anio INT UNSIGNED NOT NULL,
    tipo VARCHAR(50) NOT NULL, -- Ej: Turismo, SUV, Furgoneta, Motocicleta
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES clientes(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================================
-- 5. TABLA: citas
-- Propósito: Registro de solicitudes de mantenimiento y reparación
-- ============================================================================
CREATE TABLE citas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    vehiculo_id INT UNSIGNED NOT NULL,
    mecanico_id INT UNSIGNED NULL, -- Puede asignarse posteriormente
    fecha_hora DATETIME NOT NULL,
    motivo TEXT NOT NULL,
    horas_trabajo DECIMAL(5,2) DEFAULT 0.00,
    estado ENUM('pendiente', 'en_proceso', 'completada', 'cancelada') NOT NULL DEFAULT 'pendiente',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    actualizado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (vehiculo_id) REFERENCES vehiculos(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (mecanico_id) REFERENCES mecanicos(id) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================================
-- 6. TABLA: recambios
-- Propósito: Catálogo e inventario de piezas del taller
-- ============================================================================
CREATE TABLE recambios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(50) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    descripcion TEXT NULL,
    precio DECIMAL(10,2) NOT NULL,
    stock INT UNSIGNED NOT NULL DEFAULT 0,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================================
-- 7. TABLA INTERMEDIA: citas_recambios
-- Propósito: Relación M:N entre Citas y Recambios (Relación Usar)
-- ============================================================================
CREATE TABLE citas_recambios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cita_id INT UNSIGNED NOT NULL,
    recambio_id INT UNSIGNED NOT NULL,
    cantidad INT UNSIGNED NOT NULL DEFAULT 1,
    FOREIGN KEY (cita_id) REFERENCES citas(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (recambio_id) REFERENCES recambios(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================================
-- 8. TABLA: facturas
-- Propósito: Generación y control de cobro de facturas por cada cita
-- ============================================================================
CREATE TABLE facturas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    cita_id INT UNSIGNED NOT NULL UNIQUE,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    subtotal DECIMAL(10,2) NOT NULL,
    iva DECIMAL(5,2) NOT NULL DEFAULT 21.00,
    total DECIMAL(10,2) NOT NULL,
    estado_pago ENUM('pendiente', 'pagado', 'anulado') NOT NULL DEFAULT 'pendiente',
    FOREIGN KEY (cita_id) REFERENCES citas(id) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;