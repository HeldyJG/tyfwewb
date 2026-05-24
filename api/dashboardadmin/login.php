<?php
session_start();

// Verificar si ya está logueado y redirigir al dashboard
if (isset($_SESSION['usuario'])) {
    header('Location: index.php'); 
    exit;
}

// Mostrar mensaje de sesión cerrada si viene del logout
if (isset($_GET['logout'])) {
    $mensaje = "Has cerrado sesión correctamente";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio de Sesion - T&F</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-100 dark:bg-gray-900 transition-colors duration-200">
    <div class="fixed inset-0 bg-white dark:bg-gray-900 z-50 flex items-center justify-center">
        <div class="bg-white dark:bg-gray-800 p-8 rounded-lg shadow-lg w-full max-w-md">
            <div class="text-center mb-6">
                <div class="flex justify-center items-center">
                    <img src="/TF/assets/img/TyF.svg" alt="t&f" class="w-51 h-24 mb-4">
                </div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white">Inicia sesión en tu cuenta</h1>
            </div>
            
            <?php if(isset($_GET['error'])): ?>
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                    <span class="block sm:inline">
                        <?php 
                            switch($_GET['error']) {
                                case 'credenciales':
                                    echo 'Correo o contraseña incorrectos. Verifica tus datos.';
                                    break;
                                case 'acceso':
                                    echo 'No tienes permisos de administrador para acceder al panel.';
                                    break;
                                case 'connection':
                                    echo 'Error de conexión con la base de datos. Contacta al soporte técnico.';
                                    break;
                                default:
                                    echo 'Error al iniciar sesión. Inténtalo nuevamente.';
                            }
                        ?>
                    </span>
                </div>
            <?php endif; ?>
            
            <form action="auth.php" method="POST" class="space-y-4">
                <div>
                    <label class="block text-gray-700 dark:text-gray-300 mb-1" for="email">Correo</label>
                    <input type="email" id="email" name="email" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white" placeholder="correo@gmail.com" required>
                </div>
                <div>
                    <label class="block text-gray-700 dark:text-gray-300 mb-1" for="password">Contraseña</label>
                    <input type="password" id="password" name="password" class="w-full px-4 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 dark:bg-gray-700 dark:border-gray-600 dark:text-white" placeholder="••••••••" required>
                </div>
                <button type="submit" class="w-full bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded-lg focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-opacity-50 transition-colors duration-200">
                    Iniciar sesión
                </button>
            </form>
        </div>
    </div>
</body>
</html>
