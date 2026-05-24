<div id="dashboard-container" class="<?php echo $current_section === 'dashboard' ? '' : 'hidden'; ?> p-6 space-y-6">
    <!-- Tarjetas de Resumen -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Tarjeta Proyectos -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow hover:shadow-md transition-shadow border-l-4 border-emerald-500">
            <div class="p-5 flex items-center">
                <div class="p-3 rounded-lg bg-emerald-100 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-300 mr-4">
                    <i class="fas fa-project-diagram text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Proyectos</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-gray-200"><?= $proyecto_count ?></p>
                </div>
            </div>
        </div>

        <!-- Tarjeta Propiedades -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow hover:shadow-md transition-shadow border-l-4 border-blue-500">
            <div class="p-5 flex items-center">
                <div class="p-3 rounded-lg bg-blue-100 dark:bg-blue-900/20 text-blue-600 dark:text-blue-300 mr-4">
                    <i class="fas fa-home text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Propiedades</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-gray-200"><?= $propiedad_count ?></p>
                </div>
            </div>
        </div>

        <!-- Tarjeta Asesores -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow hover:shadow-md transition-shadow border-l-4 border-purple-500">
            <div class="p-5 flex items-center">
                <div class="p-3 rounded-lg bg-purple-100 dark:bg-purple-900/20 text-purple-600 dark:text-purple-300 mr-4">
                    <i class="fas fa-user-tie text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Asesores</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-gray-200"><?= $asesor_count ?></p>
                </div>
            </div>
        </div>

        <!-- Tarjeta Clientes -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow hover:shadow-md transition-shadow border-l-4 border-amber-500">
            <div class="p-5 flex items-center">
                <div class="p-3 rounded-lg bg-amber-100 dark:bg-amber-900/20 text-amber-600 dark:text-amber-300 mr-4">
                    <i class="fas fa-users text-xl"></i>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Clientes</p>
                    <p class="text-2xl font-bold text-gray-800 dark:text-gray-200"><?= $cliente_count ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Sección Principal -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Propiedades Recientes -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center">
                <h3 class="text-lg font-bold text-gray-800 dark:text-gray-200">Propiedades Recientes</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Imagen</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Nombre</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Precio</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Tipo</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        <?php if (!empty($propiedades_recientes)): ?>
                            <?php foreach ($propiedades_recientes as $propiedad): ?>
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <?php $imagen = !empty($propiedad['ruta_imagen']) ? $propiedad['ruta_imagen'] : 'img/default-property.jpg'; ?>
                                        <img src="<?= htmlspecialchars($imagen) ?>" alt="Imagen propiedad" class="h-10 w-10 rounded-md object-cover">
                                    </td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100">
                                        <?= htmlspecialchars($propiedad['nombre']) ?>
                                    </td>
                                    <td class="px-4 py-3 text-sm font-medium text-gray-900 dark:text-gray-100">
                                        <?= ($propiedad['moneda'] === 'USD' ? '$' : 'S/') . number_format($propiedad['precio'], 2) ?>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                            <?= match(strtolower($propiedad['tipo_inmueble'])) {
                                                'casa' => 'bg-red-100 text-red-800 dark:bg-red-900/20 dark:text-red-300',
                                                'departamento' => 'bg-blue-100 text-blue-800 dark:bg-blue-900/20 dark:text-blue-300',
                                                'terreno' => 'bg-green-100 text-green-800 dark:bg-green-900/20 dark:text-green-300',
                                                default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300'
                                            } ?>">
                                            <?= ucfirst($propiedad['tipo_inmueble']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No hay propiedades recientes
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Contactos Recientes -->
        <div class="bg-white dark:bg-gray-800 rounded-xl shadow overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center">
                <h3 class="text-lg font-bold text-gray-800 dark:text-gray-200">Contactos Recientes</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                    <thead class="bg-gray-50 dark:bg-gray-700">
                        <tr>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Cliente</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">DNI/Contacto</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Asesor</th>
                            <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-300 uppercase tracking-wider">Estado/Fecha</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        <?php if (!empty($contactos_recientes)): ?>
                            <?php foreach ($contactos_recientes as $contacto): ?>
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                                    <!-- Columna Cliente -->
                                    <td class="px-4 py-3">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-8 w-8 bg-blue-100 dark:bg-blue-900 rounded-full flex items-center justify-center mr-2">
                                                <span class="text-xs font-medium text-blue-600 dark:text-blue-200">
                                                    <?= strtoupper(substr($contacto['nombre_cliente'], 0, 1)) ?>
                                                </span>
                                            </div>
                                            <div>
                                                <div class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                                    <?= htmlspecialchars($contacto['nombre_cliente']) ?>
                                                </div>
                                                <div class="text-xs text-gray-500 dark:text-gray-400">
                                                    <?= date('d/m/Y', strtotime($contacto['fecha'])) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    
                                    <!-- Columna DNI y Contacto -->
                                    <td class="px-4 py-3">
                                        <div class="text-sm text-gray-900 dark:text-gray-200">
                                            <span class="font-medium">DNI:</span> <?= htmlspecialchars($contacto['dni_cliente']) ?>
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                            <a href="mailto:<?= htmlspecialchars($contacto['correo_cliente']) ?>" class="text-blue-600 dark:text-blue-400 hover:underline">
                                                <?= htmlspecialchars($contacto['correo_cliente']) ?>
                                            </a>
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            <?= htmlspecialchars($contacto['telefono_cliente']) ?>
                                        </div>
                                    </td>
                                    
                                    <!-- Columna Asesor y Cargo -->
                                    <td class="px-4 py-3">
                                        <div class="text-sm font-medium text-gray-900 dark:text-gray-100">
                                            <?= htmlspecialchars($contacto['nombre_asesor']) ?>
                                        </div>
                                        <div class="text-xs text-gray-500 dark:text-gray-400">
                                            <?= htmlspecialchars($contacto['cargo_asesor']) ?>
                                        </div>
                
                                    </td>
                                    <!-- Columna Estado y Fecha -->
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="flex flex-col items-start space-y-1">
                                            <span class="text-xs text-gray-500 dark:text-gray-400">
                                                <?= date('d/m/Y H:i', strtotime($contacto['fecha'])) ?>
                                            </span>
                                        </div>
                                    </td>                                    
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="4" class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                                    No hay contactos recientes
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>