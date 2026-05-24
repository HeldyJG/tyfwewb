<?php
require_once __DIR__ . '/../config/conexion.php';
session_start();
header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function validarCampo($valor, $patron, $campo, $error) {
    if (empty($valor) || ($patron && !preg_match($patron, $valor))) {
        return ["campo" => $campo, "error" => $error];
    }
    return null;
}

function verificarDuplicados($conn, $dni, $telefono, $correo) {
    $stmt = $conn->prepare("SELECT 'dni' as campo FROM clientes WHERE dni = ? UNION
                          SELECT 'telefono' FROM clientes WHERE telefono = ? UNION
                          SELECT 'correo' FROM clientes WHERE correo = ? LIMIT 1");
    $stmt->execute([$dni, $telefono, $correo]);
    if ($duplicado = $stmt->fetch()) {
        $mensajes = [
            'dni' => 'Este DNI ya está registrado',
            'telefono' => 'Este teléfono ya está registrado', 
            'correo' => 'Este correo ya está registrado'
        ];
        return ["campo" => $duplicado['campo'], "error" => $mensajes[$duplicado['campo']]];
    }
    return null;
}

try {
    switch ($action) {
        case 'registrar_cliente':
        case 'validar_cliente':
            $data = [
                'nombre' => trim($_POST['nombre'] ?? ''),
                'apellido' => trim($_POST['apellido'] ?? ''),
                'dni' => sanitizeInput($_POST['dni'] ?? ''),
                'telefono' => sanitizeInput($_POST['telefono'] ?? ''),
                'correo' => sanitizeInput($_POST['correo'] ?? ''),
                'tipo_consulta' => sanitizeInput($_POST['tipo_consulta'] ?? ''),
                'mensaje' => sanitizeInput($_POST['mensaje'] ?? '')
            ];
            
            $validaciones = [
                validarCampo($data['nombre'], '/^[^\d]+$/', 'nombre', 'Nombre no válido (sin números)'),
                validarCampo($data['apellido'], '/^[^\d]+$/', 'apellido', 'Apellido no válido (sin números)'),
                validarCampo($data['dni'], '/^\d{8}$/', 'dni', 'DNI requiere 8 dígitos'),
                validarCampo($data['telefono'], '/^\d{9}$/', 'telefono', 'Teléfono requiere 9 dígitos'),
                validarCampo($data['correo'], '/^[^\s@]+@[^\s@]+\.[^\s@]+$/', 'correo', 'Formato: usuario@dominio.com'),
                validarCampo($data['tipo_consulta'], null, 'tipo_consulta', 'Seleccione un tipo de consulta'),
                validarCampo($data['mensaje'], null, 'mensaje', 'Ingrese un mensaje')
            ];
            
            foreach ($validaciones as $error) {
                if ($error) {
                    echo json_encode(["success" => false] + $error);
                    exit;
                }
            }
            
            if ($duplicado = verificarDuplicados($conn, $data['dni'], $data['telefono'], $data['correo'])) {
                echo json_encode(["success" => false] + $duplicado);
                exit;
            }
            
            if ($action === 'validar_cliente') {
                echo json_encode(["success" => true]);
                break;
            }
            
            // Insertar todos los datos del cliente
            $stmt = $conn->prepare("INSERT INTO clientes 
                                  (nombre, apellido, dni, telefono, correo, tipo_consulta, mensaje) 
                                  VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $data['nombre'],
                $data['apellido'],
                $data['dni'],
                $data['telefono'],
                $data['correo'],
                $data['tipo_consulta'],
                $data['mensaje']
            ]);
            
            $cliente_id = $conn->lastInsertId();
            
            echo json_encode([
                "success" => true,
                "cliente_id" => $cliente_id,
                "message" => "Datos registrados con éxito"
            ]);
            break;
            
        case 'obtener_asesores':
            $asesores = $conn->query("SELECT asesor_id, nombre, cargo, telefono FROM asesor")->fetchAll();
            echo json_encode(["success" => true, "asesores" => $asesores]);
            break;

        case 'registrar_contacto':
            $data = json_decode(file_get_contents('php://input'), true);
            if (empty($data['cliente_id']) || empty($data['asesor_id'])) {
                echo json_encode(["success" => false, "error" => "Datos incompletos"]);
                exit;
            }
            $stmt = $conn->prepare("INSERT INTO contactos (cliente_id, asesor_id, fecha) VALUES (?, ?, NOW())");
            $stmt->execute([
                sanitizeInput($data['cliente_id']),
                sanitizeInput($data['asesor_id'])
            ]);
            echo json_encode(["success" => true, "mensaje" => "Contacto registrado con éxito"]);
            break;

            default:
                echo json_encode(["success" => false, "error" => "Acción no válida"]);
        }
    } catch (PDOException $e) {
        error_log("Error en clie_contacto.php: " . $e->getMessage());
        echo json_encode(["success" => false, "error" => "Error en el servidor"]);
    }