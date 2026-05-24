<div id="proyectos-container" class="<?php echo $current_section === 'proyectos' ? '' : 'hidden'; ?> p-6">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-200">Gestión de Proyectos</h2>
    </div>

    <div class="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div class="relative w-full sm:w-64">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-gray-400"></i>
                </div>
                <input type="text" id="table-search-proyectos" class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-700 rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="Buscar proyectos...">
            </div>
            <!-- Botón Crear -->
            <div class="w-full sm:w-auto">
                <button onclick="abrirModal('proyecto')" class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 text-white px-5 py-2 rounded-md text-base font-medium flex justify-center items-center transition duration-150">
                    <i class="fas fa-plus mr-2"></i> Crear Proyecto
                </button>
            </div>
        </div>
        
        <div class="overflow-x-auto">
            <table id="tabla-proyectos" class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Nombre</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Red.</i></th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Imagen</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    <?php if (empty($proyectos)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                No hay proyectos registrados
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($proyectos as $proyecto): ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors" data-id="<?= $proyecto['id'] ?>">
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-200">
                                <?= htmlspecialchars($proyecto['id']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                <?= htmlspecialchars($proyecto['nombre']) ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                <?php if (!empty($proyecto['url'])): ?>
                                    <a href="<?= htmlspecialchars($proyecto['url']) ?>" target="_blank" class="text-emerald-600 hover:underline">
                                        <?= htmlspecialchars($proyecto['url']) ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-gray-400 italic">Sin URL</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                <?php if (!empty($proyecto['imagen'])): ?>
                                    <img src="<?= htmlspecialchars($proyecto['imagen']) ?>" alt="Imagen de proyecto" class="w-10 h-10 rounded-full object-cover" onerror="this.src='uploads/placeholder.jpg'; this.onerror=null;">
                                <?php else: ?>
                                    <span class="text-gray-400 italic">Sin imagen</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                <div class="flex space-x-2">
                                    <button onclick="verProyecto(<?= $proyecto['id'] ?>, '<?= addslashes($proyecto['nombre']) ?>', '<?= addslashes($proyecto['url']) ?>', '<?= addslashes($proyecto['imagen'] ?? '') ?>')" 
                                            class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm flex items-center transition-colors">
                                        <i class="fas fa-eye mr-1"></i> Ver
                                    </button>
                                    <button onclick="editarProyecto(<?= $proyecto['id'] ?>, '<?= addslashes($proyecto['nombre']) ?>', '<?= addslashes($proyecto['url']) ?>', '<?= addslashes($proyecto['imagen'] ?? '') ?>')" 
                                            class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-sm flex items-center transition-colors">
                                        <i class="fas fa-edit mr-1"></i> Editar
                                    </button>
                                    <button onclick="borrarProyecto(<?= $proyecto['id'] ?>, '<?= addslashes($proyecto['nombre']) ?>')" 
                                            class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm flex items-center transition-colors">
                                        <i class="fas fa-trash mr-1"></i> Eliminar
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div id="pagination-proyectos" class="px-6 py-4 bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
            <div class="text-sm text-gray-500 dark:text-gray-400">
                Mostrando <span id="showing-proyectos">0</span> de <span id="total-proyectos">0</span> proyectos
            </div>
            <div class="flex space-x-2">
                <!-- Botones de paginación dinámica mediante js -->
            </div>
        </div>
        <?php include 'ver.php'; ?>
    </div>
</div>