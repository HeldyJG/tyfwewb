<div id="propiedades-container" class="<?php echo $current_section === 'propiedades' ? '' : 'hidden'; ?> p-6">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-2xl font-bold text-gray-800 dark:text-gray-200">Gestión de Propiedades</h2>
    </div>

    <div class="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden">
        <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <!-- Barra de búsqueda -->
            <div class="relative w-full sm:max-w-sm flex-1">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <i class="fas fa-search text-gray-400"></i>
                </div>
                <input type="text" id="table-search-propiedades" class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-700 rounded-md shadow-sm text-base focus:ring-emerald-500 focus:border-emerald-500 bg-white dark:bg-gray-800 dark:text-gray-200"
                    placeholder="Buscar propiedades...">
            </div>
            <!-- Botón Crear -->
            <div class="w-full sm:w-auto">
                <button onclick="abrirModal('propiedad')" class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 text-white px-5 py-2 rounded-md text-base font-medium flex justify-center items-center transition duration-150">
                    <i class="fas fa-plus mr-2"></i> Crear Propiedad
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table id="tabla-propiedades" class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-700">
                    <tr>
                        <th
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            ID</th>
                        <th
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Tipo</th>
                        <th
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Nombre</th>
                        <th
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Ubicación</th>
                        <th
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Precio</th>
                        <th
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Operación</th>
                        <th
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Imágenes</th>
                        <th
                            class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">
                            Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                    <?php if (empty($propiedades)): ?>
                        <tr>
                            <td colspan="8" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                No hay propiedades registradas
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($propiedades as $propiedad): ?>
                            <?php
                            // Obtener imágenes usando INNER JOIN
                            $sqlImagenes = "SELECT pi.id, pi.ruta_imagen FROM propiedad_imagen pi INNER JOIN propiedades p ON pi.propiedad_id = p.id WHERE p.id = :propiedad_id";
                            $stmtImagenes = $conn->prepare($sqlImagenes);
                            $stmtImagenes->bindParam(':propiedad_id', $propiedad['id'], PDO::PARAM_INT);
                            $stmtImagenes->execute();
                            $imagenes = $stmtImagenes->fetchAll(PDO::FETCH_ASSOC);

                            // Clase para tipo de propiedad
                            $tipoClasses = [
                                'casa' => 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
                                'departamento' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
                                'terreno' => 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300'
                            ];
                            $tipoClass = $tipoClasses[strtolower($propiedad['tipo_inmueble'])] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300';

                            // Clase para tipo de operación
                            $operacionClasses = [
                                'Venta' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/20 dark:text-yellow-300',
                                'Alquiler' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/20 dark:text-indigo-300',
                                'Alquiler con opción a compra' => 'bg-teal-100 text-teal-800 dark:bg-teal-900/20 dark:text-teal-300'
                            ];
                            $operacionClass = $operacionClasses[$propiedad['tipo_operacion']] ?? 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300';
                            ?>
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                                data-id="<?= $propiedad['id'] ?>">
                                <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-200">
                                    <?= htmlspecialchars($propiedad['id']) ?>
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold <?= $tipoClass ?>">
                                        <?= ucfirst($propiedad['tipo_inmueble']) ?>
                                    </span>
                                </td>

                                <td class="px-4 py-3 max-w-[160px] truncate text-sm text-gray-500 dark:text-gray-400">
                                    <?= htmlspecialchars($propiedad['nombre']) ?>
                                </td>

                                <td class="px-4 py-3 max-w-[160px] truncate text-sm text-gray-500 dark:text-gray-400">
                                    <?= htmlspecialchars($propiedad['ubicacion']) ?>
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    <?= ($propiedad['moneda'] === 'USD') ? '$' : 'S/' ?>
                                    <?= number_format($propiedad['precio'], 2) ?>
                                </td>

                                <td class="px-4 py-3 whitespace-nowrap">
                                    <span class="px-2 py-1 rounded-full text-xs font-semibold <?= $operacionClass ?>">
                                        <?= htmlspecialchars($propiedad['tipo_operacion']) ?>
                                    </span>
                                </td>

                                <td class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                    <div class="max-w-[500px] overflow-x-auto">
                                        <div class="flex gap-3">
                                            <?php if (!empty($imagenes)): ?>
                                                <?php foreach ($imagenes as $img): ?>
                                                    <div class="relative flex-shrink-0">
                                                        <img src="<?= htmlspecialchars($img['ruta_imagen']) ?>"
                                                            class="w-24 h-20 object-cover rounded border border-gray-200 dark:border-gray-700"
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
                                            onclick="verPropiedad(<?= $propiedad['id'] ?>, '<?= htmlspecialchars($propiedad['nombre']) ?>', '<?= htmlspecialchars($propiedad['tipo_inmueble']) ?>', '<?= htmlspecialchars($propiedad['ubicacion']) ?>', <?= $propiedad['precio'] ?>, '<?= htmlspecialchars($propiedad['moneda']) ?>', '<?= htmlspecialchars($propiedad['area_terreno']) ?>', <?= $propiedad['nivel'] ? $propiedad['nivel'] : 'null' ?>, '<?= htmlspecialchars($propiedad['tipo_operacion']) ?>', '<?= htmlspecialchars($propiedad['ambiente']) ?>', <?= htmlspecialchars(json_encode($imagenes), ENT_QUOTES, 'UTF-8') ?>)"
                                            class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded text-sm flex items-center transition-colors">
                                            <i class="fas fa-eye mr-1"></i> Ver
                                        </button>
                                        <button
                                            onclick="editarPropiedad(<?= $propiedad['id'] ?>, '<?= addslashes($propiedad['nombre']) ?>', '<?= addslashes($propiedad['ubicacion']) ?>', <?= $propiedad['precio'] ?>, '<?= $propiedad['tipo_inmueble'] ?>', '<?= $propiedad['area_terreno'] ?>', <?= $propiedad['nivel'] ?? 'null' ?>, <?= htmlspecialchars(json_encode($imagenes), ENT_QUOTES, 'UTF-8') ?>, '<?= $propiedad['tipo_operacion'] ?>', <?= htmlspecialchars($propiedad['ambiente'], ENT_QUOTES, 'UTF-8') ?>, '<?= $propiedad['moneda'] ?>')"
                                            class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-sm flex items-center transition-colors">
                                            <i class="fas fa-edit mr-1"></i> Editar
                                        </button>
                                        <button
                                            onclick="borrarPropiedad(<?= $propiedad['id'] ?>, '<?= addslashes($propiedad['nombre']) ?>')"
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
        <div id="pagination-propiedades"
            class="px-6 py-4 bg-white dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
            <div class="text-sm text-gray-500 dark:text-gray-400">Mostrando <span id="showing-propiedades">0</span> de
                <span id="total-propiedades">0</span> propiedades
            </div>
            <div class="flex space-x-2">
                <!-- Botones de paginación dinámica mediante js -->
            </div>
        </div>
        <?php include 'ver.php'; ?>
    </div>
</div>