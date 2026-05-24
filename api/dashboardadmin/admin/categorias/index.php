<div id="categorias-container" class="<?php echo $current_section === 'categorias' ? '' : 'hidden'; ?> p-6">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-200">Gestión de Categorías</h2>
    </div>

    <div class="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div class="relative w-full sm:w-64">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-gray-400"></i>
                </div>
                <input type="text" id="table-search-categorias"
                    class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-700 rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 bg-white dark:bg-gray-800 dark:text-gray-200"
                    placeholder="Buscar categorías...">
            </div>
            <!-- Botón Crear -->
            <div class="w-full sm:w-auto">
                <button onclick="abrirModal('categoria')" class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 text-white px-5 py-2 rounded-md text-base font-medium flex justify-center items-center transition duration-150">
                    <i class="fas fa-plus mr-2"></i> Crear Categoría
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table id="tabla-categorias" class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">ID</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Nombre</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Proyecto</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Imágenes</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    <?php if (empty($categorias)): ?>
                        <tr>
                            <td colspan="5" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                No hay categorías registradas
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($categorias as $categoria): ?>
                            <?php
                            // Obtener imágenes usando INNER JOIN
                            $sqlImagenes = "SELECT ci.id, ci.ruta_imagen FROM categoria_imagen ci INNER JOIN categoria_proyecto cp ON ci.categoria_id = cp.id WHERE cp.id = :categoria_id";
                            $stmtImagenes = $conn->prepare($sqlImagenes);
                            $stmtImagenes->bindParam(':categoria_id', $categoria['id'], PDO::PARAM_INT);
                            $stmtImagenes->execute();
                            $imagenes = $stmtImagenes->fetchAll(PDO::FETCH_ASSOC);
                            ?>
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors" data-id="<?= $categoria['id'] ?>">
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-200">
                                    <?= htmlspecialchars($categoria['id']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    <?= htmlspecialchars($categoria['nombre']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    <?= htmlspecialchars($categoria['proyecto_nombre']) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    <div class="max-w-[300px] overflow-x-auto">
                                        <div class="flex gap-2">
                                            <?php if (!empty($imagenes)): ?>
                                                <?php foreach ($imagenes as $img): ?>
                                                    <div class="relative flex-shrink-0">
                                                        <img src="<?= htmlspecialchars($img['ruta_imagen']) ?>"
                                                            class="w-16 h-16 object-cover rounded border border-gray-200 dark:border-gray-700"
                                                            alt="Imagen"
                                                            onerror="this.src='uploads/placeholder.jpg'; this.onerror=null;">
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <span class="text-gray-400 italic">Sin imágenes</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    <div class="flex space-x-2">
                                        <button
                                            onclick="verCategoria(<?= $categoria['id'] ?>, '<?= addslashes($categoria['nombre']) ?>', '<?= addslashes($categoria['proyecto_nombre']) ?>', <?= htmlspecialchars(json_encode($imagenes), ENT_QUOTES, 'UTF-8') ?>)"
                                            class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm flex items-center transition-colors">
                                            <i class="fas fa-eye mr-1"></i> Ver
                                        </button>
                                        <button
                                        onclick="editarCategoria(<?= $categoria['id'] ?>, '<?= htmlspecialchars($categoria['nombre']) ?>', <?= $categoria['proyecto_id'] ?>, <?= htmlspecialchars(json_encode($imagenes), ENT_QUOTES, 'UTF-8') ?>)"                                        class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-sm flex items-center transition-colors">
                                            <i class="fas fa-edit mr-1"></i> Editar
                                        </button>
                                        <button
                                            onclick="borrarCategoria(<?= $categoria['id'] ?>, '<?= addslashes($categoria['nombre']) ?>')"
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
        <div id="pagination-categorias"
            class="px-6 py-4 bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
            <div class="text-sm text-gray-500 dark:text-gray-400">
                Mostrando <span id="showing-categorias">0</span> de <span id="total-categorias">0</span> categorías
            </div>
            <div class="flex space-x-2">
                <!-- Botones de paginación dinámica mediante js -->
            </div>
        </div>
        <?php include 'ver.php'; ?>
    </div>
</div>