<!-- Modal Historial de Actividades -->
<div id="modal-actividad" class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm hidden flex justify-center items-center z-30 p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-6xl h-[90vh] overflow-hidden flex">
        <!-- Sidebar - Filtros -->
        <div class="w-64 bg-gray-50 dark:bg-gray-900 border-r border-gray-200 dark:border-gray-700 p-4 hidden md:block">
            <h3 class="font-semibold text-lg mb-4 text-gray-800 dark:text-gray-200">Filtros</h3>
            <ul class="space-y-2">
                <li>
                    <button onclick="filtrarActividades('todas')" class="w-full text-left px-3 py-2 rounded-lg flex items-center justify-between bg-emerald-100 dark:bg-emerald-900/30 text-emerald-800 dark:text-emerald-200">
                        <span>Todas las actividades</span>
                        <span id="count-todas" class="bg-emerald-600 text-white text-xs px-2 py-1 rounded-full">0</span>
                    </button>
                </li>
                <li>
                    <button onclick="filtrarActividades('navegacion')" class="w-full text-left px-3 py-2 rounded-lg flex items-center justify-between hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300">
                        <span class="flex items-center">
                            <i class="fas fa-compass mr-2 text-blue-500"></i> Navegación </span>
                        <span id="count-navegacion" class="bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-300 text-xs px-2 py-1 rounded-full">0</span>
                    </button>
                </li>
                <li>
                    <button onclick="filtrarActividades('busqueda')" class="w-full text-left px-3 py-2 rounded-lg flex items-center justify-between hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300">
                        <span class="flex items-center"><i class="fas fa-search mr-2 text-purple-500"></i> Búsquedas</span>
                        <span id="count-busqueda" class="bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-300 text-xs px-2 py-1 rounded-full">0</span>
                    </button>
                </li>
                <li>
                    <button onclick="filtrarActividades('creacion')" class="w-full text-left px-3 py-2 rounded-lg flex items-center justify-between hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300">
                        <span class="flex items-center">
                            <i class="fas fa-plus-circle mr-2 text-green-500"></i> Creaciones
                        </span>
                        <span id="count-creacion" class="bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-300 text-xs px-2 py-1 rounded-full">0</span>
                    </button>
                </li>
                <li>
                    <button onclick="filtrarActividades('edicion')" class="w-full text-left px-3 py-2 rounded-lg flex items-center justify-between hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300">
                        <span class="flex items-center">
                            <i class="fas fa-edit mr-2 text-yellow-500"></i> Ediciones
                        </span>
                        <span id="count-edicion" class="bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-300 text-xs px-2 py-1 rounded-full">0</span>
                    </button>
                </li>
                <li>
                    <button onclick="filtrarActividades('eliminacion')" class="w-full text-left px-3 py-2 rounded-lg flex items-center justify-between hover:bg-gray-100 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300">
                        <span class="flex items-center">
                            <i class="fas fa-trash-alt mr-2 text-red-500"></i> Eliminaciones
                        </span>
                        <span id="count-eliminacion" class="bg-gray-200 dark:bg-gray-700 text-gray-800 dark:text-gray-300 text-xs px-2 py-1 rounded-full">0</span>
                    </button>
                </li>
            </ul>
        </div>

        <!-- Contenido principal -->
        <div class="flex-1 flex flex-col overflow-hidden">
            <div class="bg-gradient-to-r from-emerald-600 to-emerald-500 px-6 py-4 rounded-t-xl sticky top-0 z-10">
                <div class="flex justify-between items-center">
                    <h2 class="text-xl font-bold text-white">Historial de Actividades</h2>
                    <button onclick="cerrarModal('actividad')" class="text-white hover:text-emerald-200 transition-all duration-200 ease-in-out transform hover:scale-110 focus:outline-none focus:ring-2 focus:ring-white focus:ring-opacity-50 p-1 rounded-full">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="mt-2 md:hidden">
                    <select id="filtro-movil" onchange="filtrarActividades(this.value)" class="block w-full border border-white bg-white-700 bg-opacity-30 text-emerald-600 rounded-md py-1 px-2 text-sm">
                        <option value="todas">Todas las actividades</option>
                        <option value="navegacion">Navegación</option>
                        <option value="busqueda">Búsquedas</option>
                        <option value="creacion">Creaciones</option>
                        <option value="edicion">Ediciones</option>
                        <option value="eliminacion">Eliminaciones</option>
                    </select>
                </div>
            </div>
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 sticky top-16 z-10 flex justify-between items-center">
                <div class="text-sm text-gray-600 dark:text-gray-400">
                    Mostrando <span id="actividad-count" class="font-semibold">0</span> actividades
                </div>
                <div class="flex items-center space-x-4 w-full max-w-xl">
                    <!-- Icono de búsqueda y campo de texto -->
                    <div class="relative flex-1">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                        <input type="text" id="actividad-search" placeholder="Buscar en actividades..."
                            class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-700 rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 text-sm bg-white dark:bg-gray-800 dark:text-gray-200">
                    </div>
                </div>
            </div>
            <!-- Lista de actividades -->
            <div id="actividad-list" class="flex-1 overflow-y-auto p-4 bg-white dark:bg-gray-800">
                <!-- Carga de actividades dinámica-->
                <div class="text-center py-8">
                    <i class="fas fa-clipboard-list text-4xl text-gray-300 dark:text-gray-600 mb-2"></i>
                    <p class="text-gray-500 dark:text-gray-400">No hay actividades registradas</p>
                </div>
            </div>
        </div>
    </div>
</div>