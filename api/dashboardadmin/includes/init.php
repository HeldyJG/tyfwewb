<?php
require_once __DIR__ . '/../conexion.php';
require_once 'functions.php';
//obtener datos para dashboard
$proyecto_count = getCount($conn, "proyecto");
$propiedad_count = getCount($conn, "propiedades");
$asesor_count = getCount($conn, "asesor");
$cliente_count = getCount($conn, "clientes");
$contacto_count = getCount($conn, "contactos");

// Propiedades recientes
$sql_propiedades_recientes = "SELECT p.*, pi.ruta_imagen FROM propiedades p INNER JOIN (SELECT propiedad_id, MIN(id) AS primera_imagen_id FROM propiedad_imagen GROUP BY propiedad_id) prim ON p.id = prim.propiedad_id INNER JOIN propiedad_imagen pi ON pi.id = prim.primera_imagen_id ORDER BY p.id DESC LIMIT 5;";
$propiedades_recientes = $conn->query($sql_propiedades_recientes)->fetchAll(PDO::FETCH_ASSOC);


// Contactos recientes
$sql_contactos_recientes = "SELECT c.fecha, cli.nombre AS nombre_cliente, cli.apellido AS apellido_cliente, cli.dni AS dni_cliente, cli.telefono AS telefono_cliente, cli.correo AS correo_cliente, cli.tipo_consulta AS tipo_consulta_cliente, cli.mensaje AS mensaje_cliente, a.nombre AS nombre_asesor, a.cargo AS cargo_asesor, a.telefono AS telefono_asesor FROM contactos c INNER JOIN clientes cli ON c.cliente_id = cli.cliente_id INNER JOIN asesor a ON c.asesor_id = a.asesor_id ORDER BY c.fecha DESC LIMIT 5";$contactos_recientes = $conn->query($sql_contactos_recientes)->fetchAll(PDO::FETCH_ASSOC);

define('UPLOAD_DIR', 'uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);

// Crear directorio base
if (!file_exists(UPLOAD_DIR)) {
    mkdir(UPLOAD_DIR, 0755, true);
}

// Crear estructura de directorios jerárquica basada en la base de datos
createDatabaseDirectoryStructure($conn);
