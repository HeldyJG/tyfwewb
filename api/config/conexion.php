<?php
// Configuración de base de datos
define('DB_HOST', 'localhost');
define('DB_NAME', 'tyfinmob_tf'); // Nombre de la BD
define('DB_USER', 'root'); // Usuario
define('DB_PASS', ''); // Contraseña
define('ENVIRONMENT', 'development'); // 'development' o 'production'

// Establecer conexión
try {
    $conn = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    header('Content-Type: application/json');
    error_log("[" . date('Y-m-d H:i:s') . "] Error de conexión: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'error' => 'Error de conexión con la base de datos',
        'details' => ENVIRONMENT === 'development' ? $e->getMessage() : null,
        'code' => 'DB_CONN_001'
    ]);
    exit;
}