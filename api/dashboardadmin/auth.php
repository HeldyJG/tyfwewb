<?php
session_start();
require_once __DIR__ . '/conexion.php';

// Función para logging seguro
function logDebug($message) {
    error_log("[AUTH DEBUG] " . $message);
}

// Obtener datos del formulario
$email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
$password = $_POST['password'] ?? ''; // No sanitizar la contraseña para preservar caracteres especiales

// Validar que los campos no estén vacíos
if (empty($email) || empty($password)) {
    logDebug("Campos vacíos - Email: '$email', Password: " . (empty($password) ? 'vacío' : 'presente'));
    header('Location: login.php?error=credenciales');
    exit;
}

logDebug("Intento de login con email: " . $email);

try {
    $stmt = $conn->prepare("SELECT id, nombre, email, rol, contrasena FROM usuarios WHERE email = :email");
    $stmt->bindParam(':email', $email);
    $stmt->execute();

    if ($stmt->rowCount() === 1) {
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        
        logDebug("Usuario encontrado - ID: " . $usuario['id'] . ", Email: " . $usuario['email'] . ", Rol: " . $usuario['rol']);
        
        $contrasenaBD = $usuario['contrasena'];
        $passwordCorrecto = false;

        // Verificar si la contraseña está hasheada o es texto plano
        if (password_get_info($contrasenaBD)['algo'] !== null) {
            // Contraseña hasheada - usar password_verify
            logDebug("Verificando contraseña hasheada");
            if (password_verify($password, $contrasenaBD)) {
                $passwordCorrecto = true;
                logDebug("Contraseña hasheada verificada correctamente");
            } else {
                logDebug("Contraseña hasheada no coincide");
            }
        } else {
            // Contraseña en texto plano - comparación directa
            logDebug("Verificando contraseña en texto plano");
            if ($password === $contrasenaBD) {
                $passwordCorrecto = true;
                logDebug("Contraseña en texto plano verificada correctamente");
                
                // Actualizar a hash para mayor seguridad
                $nuevoHash = password_hash($password, PASSWORD_DEFAULT);
                $update = $conn->prepare("UPDATE usuarios SET contrasena = :hash WHERE id = :id");
                $update->bindParam(':hash', $nuevoHash);
                $update->bindParam(':id', $usuario['id']);
                $update->execute();
                logDebug("Contraseña actualizada a hash para usuario ID: " . $usuario['id']);
            } else {
                logDebug("Contraseña en texto plano no coincide. Esperada: '$contrasenaBD', Recibida: '$password'");
            }
        }

        if ($passwordCorrecto) {
            // Verificar rol (case insensitive)
            $rolUsuario = strtolower(trim($usuario['rol']));
            if ($rolUsuario === 'administrador') {
                $_SESSION['usuario'] = [
                    'id' => $usuario['id'],
                    'nombre' => $usuario['nombre'],
                    'email' => $usuario['email'],
                    'rol' => $usuario['rol']
                ];
                
                logDebug("Login exitoso para usuario ID: " . $usuario['id']);
                header('Location: index.php');
                exit;
            } else {
                logDebug("Acceso denegado - Rol incorrecto: '" . $usuario['rol'] . "' (esperado: 'administrador')");
                header('Location: login.php?error=acceso');
                exit;
            }
        } else {
            logDebug("Contraseña incorrecta para email: " . $email);
            header('Location: login.php?error=credenciales');
            exit;
        }
    } else {
        logDebug("Usuario no encontrado con email: " . $email);
        header('Location: login.php?error=credenciales');
        exit;
    }
} catch (PDOException $e) {
    logDebug("Error de BD: " . $e->getMessage());
    header('Location: login.php?error=connection');
    exit;
}
?>
