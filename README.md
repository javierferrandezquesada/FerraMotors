# FerraMotors - Sistema de Gestión Integral para Taller Mecánico

Proyecto de Integración Intermodular para los módulos de **Acceso a Datos (AD)** y **Desarrollo de Interfaces (DI)**.

## 🛠️ Tecnologías
- **Backend:** PHP (POO, PDO Singleton, servicios web `_sw.php` que responden en JSON)
- **Frontend:** HTML5, CSS3, JavaScript (AJAX con Fetch API)
- **Base de Datos:** MySQL

## 📂 Estructura del Proyecto
- `backend/config/`: Clase de conexión a la Base de Datos (`Conexion.php`).
- `backend/models/`: Clases de las entidades (Usuario, Cliente, Mecanico, Vehiculo, Cita, Recambio, Factura).
- `backend/endpoints/`: Servicios web `_sw.php` que reciben las peticiones AJAX.
- `frontend/`: Interfaz de usuario (`html/`, `css/`, `js/` e `img/`).
- `sql/`: Script de la base de datos MySQL (`ferramotors_db.sql`).
- `diagramas/`: Diagrama EER de la base de datos y wireframes.
- `planificacion/`: Planificación del proyecto (Trello).
