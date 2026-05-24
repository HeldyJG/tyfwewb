<div id="asesores-container" class="<?php echo $current_section === 'asesores' ? '' : 'hidden'; ?> p-6">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-200">Gestión de Asesores</h2>
    </div>

    <div class="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div class="relative w-full sm:w-64">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-gray-400"></i>
                </div>
                <input type="text" id="table-search-asesores" class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-700 rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 bg-white dark:bg-gray-800 dark:text-gray-200" placeholder="Buscar asesores...">
            </div>
            <!-- Botón Crear -->
            <div class="w-full sm:w-auto">
                <button onclick="abrirModal('asesor')" class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 text-white px-5 py-2 rounded-md text-base font-medium flex justify-center items-center transition duration-150">
                    <i class="fas fa-plus mr-2"></i> Crear Asesor
                </button>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table id="tabla-asesores" class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Nombre</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Cargo</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Teléfono</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Imagen</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    <?php if (empty($asesores)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                No hay asesores registrados
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($asesores as $asesor): ?>
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                                data-id="<?= $asesor['asesor_id'] ?>">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-200">
                                    <?= htmlspecialchars($asesor['asesor_id']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    <?= htmlspecialchars($asesor['nombre']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    <span
                                        class="px-2 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-300">
                                        <?= htmlspecialchars($asesor['cargo']) ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    <?= htmlspecialchars($asesor['telefono']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    <?php if (!empty($asesor['imagen']) && file_exists($asesor['imagen'])): ?>
                                        <img src="<?= htmlspecialchars($asesor['imagen']) ?>" class="w-10 h-10 rounded-full object-cover">
                                    <?php else: ?>
                                        <span class="text-gray-400 italic">Sin imagen</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex space-x-2">
                                        <button
                                            onclick="verAsesor(<?= $asesor['asesor_id'] ?>, '<?= addslashes($asesor['nombre']) ?>', '<?= addslashes($asesor['cargo']) ?>', '<?= addslashes($asesor['telefono']) ?>', '<?= addslashes($asesor['imagen'] ?? '') ?>')"
                                            class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm flex items-center transition-colors">
                                            <i class="fas fa-eye mr-1"></i> Ver
                                        </button>
                                        <button
                                            onclick="editarAsesor(<?= $asesor['asesor_id'] ?>, '<?= addslashes($asesor['nombre']) ?>', '<?= addslashes($asesor['cargo']) ?>', '<?= addslashes($asesor['telefono']) ?>', '<?= addslashes($asesor['imagen'] ?? '') ?>')"
                                            class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-sm flex items-center transition-colors">
                                            <i class="fas fa-edit mr-1"></i> Editar
                                        </button>
                                        <button
                                            onclick="borrarAsesor(<?= $asesor['asesor_id'] ?>, '<?= addslashes($asesor['nombre']) ?>')"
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
        <div id="pagination-asesores"
            class="px-6 py-4 bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
            <div class="text-sm text-gray-500 dark:text-gray-400">Mostrando <span id="showing-asesores">0</span> de <span id="total-asesores">0</span> asesores </div>
            <div class="flex space-x-2">
                <!-- Botones de paginación dinámica mediante js -->
            </div>
        </div>
        <?php include 'ver.php'; ?>
    </div>
</div>