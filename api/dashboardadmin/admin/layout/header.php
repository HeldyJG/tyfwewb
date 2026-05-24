<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Administrativo</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { 
            darkMode: 'class', 
            theme: { 
                extend: { 
                    colors: { 
                        emerald: {
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            200: '#a7f3d0',
                            300: '#6ee7b7',
                            400: '#34d399',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                            800: '#065f46',
                            900: '#064e3b',
                        }
                    }
                }
            }
        }
    </script>
<script>
    (function() {
        if (!sessionStorage.getItem('sessionInitialized')) {  // cuando se inicia recién sesion será modo claro.
            document.documentElement.classList.remove('dark');
            localStorage.setItem("darkMode", "false");
            sessionStorage.setItem('sessionInitialized', 'true'); 
        } else {
            // Si no es la primera carga, respetar la preferencia del usuario
            const savedMode = localStorage.getItem("darkMode");
            if (savedMode === 'true') {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        }
    })();
</script>
</head>
<body class="bg-gray-100 dark:bg-gray-900 transition-colors duration-200 h-full flex flex-col">
    <!-- Notification -->
    <div id="notification"class="fixed top-4 right-4 z-50 hidden transition-transform duration-300 transform translate-y-[-100%]">
        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-lg border-l-4 border-emerald-500 p-4 w-80 relative">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i id="notification-icon" class="fas fa-check-circle text-emerald-500 text-xl"></i>
                </div>
                <div class="ml-3">
                    <h3 id="notification-title" class="text-sm font-medium text-gray-900 dark:text-white"></h3>
                    <p id="notification-message" class="mt-1 text-sm text-gray-500 dark:text-gray-300"></p>
                </div>
            </div>
        </div>
    </div>
    <header class="bg-white dark:bg-gray-800 shadow-md h-[60px] z-20">
        <!-- Sidebar -->
        <div id="sidebar" class="fixed inset-y-0 left-0 w-64 bg-white dark:bg-gray-800 shadow-md transform -translate-x-full md:translate-x-0 transition-transform duration-300 z-20">
            <div class="flex flex-col h-full">
                <div class="flex items-center justify-between px-4 py-3 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex items-center">
                        <img src="/TF/assets/img/logo-tf.png" alt="Logo" class="w-10 h-10 rounded-full">
                        <div class="ml-3">
                            <h1 class="text-lg font-semibold text-gray-800 dark:text-gray-200">Panel</h1>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Gestión Inmobiliaria</p>
                        </div>
                    </div>
                </div>
                <nav class="flex-1 px-2 py-4 space-y-1 overflow-y-auto">
                    <a href="?section=dashboard" class="<?php echo $current_section === 'dashboard' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'; ?> group flex items-center px-3 py-2 text-sm font-medium rounded-md transition-colors">
                        <i class="fas fa-tachometer-alt mr-3 text-lg <?php echo $current_section === 'dashboard' ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-gray-400'; ?>"></i>
                        Dashboard</a>
                    <a href="?section=proyectos" class="<?php echo $current_section === 'proyectos' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'; ?> group flex items-center px-3 py-2 text-sm font-medium rounded-md transition-colors">
                        <i class="fas fa-project-diagram mr-3 text-lg <?php echo $current_section === 'proyectos' ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-gray-400'; ?>"></i>
                        Proyectos
                    </a>
                    <a href="?section=categorias" class="<?php echo $current_section === 'categorias' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'; ?> group flex items-center px-3 py-2 text-sm font-medium rounded-md transition-colors">
                        <i class="fas fa-tags mr-3 text-lg <?php echo $current_section === 'categorias' ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-gray-400'; ?>"></i>
                        Categorías
                    </a>
                    <a href="?section=propiedades" class="<?php echo $current_section === 'propiedades' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'; ?> group flex items-center px-3 py-2 text-sm font-medium rounded-md transition-colors">
                        <i class="fas fa-home mr-3 text-lg <?php echo $current_section === 'propiedades' ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-gray-400'; ?>"></i>
                        Propiedades
                    </a>
                    <a href="?section=asesores" class="<?php echo $current_section === 'asesores' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'; ?> group flex items-center px-3 py-2 text-sm font-medium rounded-md transition-colors">
                        <i class="fas fa-user-tie mr-3 text-lg <?php echo $current_section === 'asesores' ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-gray-400'; ?>"></i>
                        Asesores
                    </a>
                    <a href="?section=clientes" class="<?php echo $current_section === 'clientes' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'; ?> group flex items-center px-3 py-2 text-sm font-medium rounded-md transition-colors">
                        <i class="fas fa-users mr-3 text-lg <?php echo $current_section === 'clientes' ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-gray-400'; ?>"></i>
                        Clientes
                    </a>
                </nav>
            </div>
        </div>

        <!-- Contenido Principal -->
        <main class="flex-1 md:ml-64 min-h-screen">
            <!-- Navegaciòn superior -->
            <div class="bg-white dark:bg-gray-800 shadow">
                <div class="bg-white dark:bg-gray-800 shadow-md h-[68px] z-20">
                    <div class="flex justify-between h-16">
                        <div class="flex px-2 lg:px-0">
                            <div class="flex-shrink-0 flex items-center">
                                <button id="menu-btn" onclick="toggleSidebar()" class="md:hidden p-2 rounded-md text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 focus:outline-none">
                                    <i class="fas fa-bars"></i>
                                </button>
                            </div>
                        </div>
                        <div class="flex items-center space-x-4 h-full">
                            <div class="relative">
                                <div class="flex items-center relative">
                                    <button id="user-menu-button" class="flex items-center gap-2 p-2 rounded-full text-gray-600 dark:text-gray-300 hover:text-gray-900 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none">
                                        <img src="/TF/assets/img/casitas/acercade.2.jpeg" alt="Perfil" class="h-8 w-8 rounded-full object-cover" />
                                        <span class="hidden sm:inline">Administrador</span>
                                        <i class="fas fa-chevron-down ml-1 text-xs"></i>
                                    </button>
                                    <!-- Menú desplegable -->
                                     <div id="user-menu" class="absolute right-0 top-12 w-64 bg-white dark:bg-gray-800 rounded-md shadow-xl py-1 z-10 border border-gray-200 dark:border-gray-700 hidden">
                                        <a href="#" onclick="toggleDarkMode()" class="flex items-center px-4 py-3 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                            <i class="fas fa-moon mr-3 text-gray-400" id="dark-mode-icon"></i>
                                            <span id="dark-mode-text">Modo Oscuro</span>
                                        </a>
                                        <button onclick="mostrarActividad()" class="flex items-center px-4 py-3 text-sm text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                            <i class="fas fa-history mr-3 text-gray-400"></i>Historial de Actividad
                                        </button>
                                        <a href="./cerrar_session.php" class="block px-4 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-gray-100 dark:hover:bg-gray-700" role="menuitem">
                                            <i class="fas fa-sign-out-alt mr-2"></i> Cerrar Sesión
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                <!-- Mobile menu -->
                <div id="mobile-menu" class="lg:hidden hidden bg-white dark:bg-gray-800 shadow-md absolute w-full z-10">
                    <div class="px-2 pt-2 pb-3 space-y-1">
                        <a href="?section=dashboard" class="<?php echo $current_section === 'dashboard' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'; ?> block px-3 py-2 rounded-md text-base font-medium">
                            <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                        </a>
                        <a href="?section=proyectos" class="<?php echo $current_section === 'proyectos' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'; ?> block px-3 py-2 rounded-md text-base font-medium">
                            <i class="fas fa-project-diagram mr-2"></i> Proyectos
                        </a>
                        <a href="?section=categorias" class="<?php echo $current_section === 'categorias' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'; ?> block px-3 py-2 rounded-md text-base font-medium">
                            <i class="fas fa-tags mr-2"></i> Categorías
                        </a>
                        <a href="?section=propiedades" class="<?php echo $current_section === 'propiedades' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'; ?> block px-3 py-2 rounded-md text-base font-medium">
                            <i class="fas fa-home mr-2"></i> Propiedades
                        </a>
                        <a href="?section=asesores" class="<?php echo $current_section === 'asesores' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'; ?> block px-3 py-2 rounded-md text-base font-medium">
                            <i class="fas fa-user-tie mr-2"></i> Asesores
                        </a>
                        <a href="?section=clientes" class="<?php echo $current_section === 'clientes' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-200' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700'; ?> block px-3 py-2 rounded-md text-base font-medium">
                            <i class="fas fa-users mr-2"></i> Clientes
                        </a>
                    </div>
                </div>
            </div>
