<!-- Modal Propiedad -->
<div id="modal-propiedad"
    class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm hidden flex justify-center items-start z-50 p-4 overflow-y-auto">
    <div
        class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-4xl max-h-[90vh] overflow-hidden flex flex-col">
        <div class="bg-gradient-to-r from-emerald-600 to-emerald-500 px-6 py-3 flex justify-between items-center">
            <h2 class="text-xl font-bold text-white" id="modal-propiedad-title">Añadir Propiedad</h2>
            <button onclick="cerrarModal('propiedad')"
                class="text-white hover:text-emerald-200 transition-all duration-200 ease-in-out transform hover:scale-110 focus:outline-none focus:ring-2 focus:ring-white focus:ring-opacity-50 p-1 rounded-full">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <form id="form-propiedad" method="POST" action="" class="p-5 overflow-y-auto" enctype="multipart/form-data">
            <input type="hidden" name="action" value="guardar_propiedad">
            <input type="hidden" id="propiedad-id" name="id">
            <div id="imagenes-eliminadas-container">
                <!--Carga dinamica para imagenes eliminadas-->
            </div>
            <input type="hidden" id="propiedad-imagenes" name="imagenes" value="[]">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="space-y-3">
                    <div>
                        <label for="propiedad-tipo_inmueble"
                            class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tipo de Inmueble</label>
                        <select id="propiedad-tipo_inmueble" name="tipo_inmueble" required
                            class="focus:ring-emerald-500 focus:border-emerald-500 block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 dark:text-gray-200">
                            <option value="casa">Casa</option>
                            <option value="departamento">Departamento</option>
                            <option value="terreno">Terreno</option>
                        </select>
                    </div>

                    <div>
                        <label for="propiedad-nombre"
                            class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nombre</label>
                        <input type="text" id="propiedad-nombre" name="nombre" required
                            class="focus:ring-emerald-500 focus:border-emerald-500 block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 dark:text-gray-200">
                    </div>

                    <div>
                        <label for="propiedad-ubicacion"
                            class="block text-sm font-medium text-gray-700 dark:text-gray-300">Ubicación</label>
                        <div class="relative rounded-md shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-map-marker-alt text-gray-400 text-sm"></i>
                            </div>
                            <input type="text" id="propiedad-ubicacion" name="ubicacion" required
                                class="focus:ring-emerald-500 focus:border-emerald-500 block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 dark:text-gray-200">
                        </div>
                    </div>

                    <div class="flex space-x-4">
                        <div class="flex-1">
                            <label for="propiedad-precio"
                                class="block text-sm font-medium text-gray-700 dark:text-gray-300">Precio</label>
                            <div class="relative rounded-md shadow-sm">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-dollar-sign text-gray-400 text-sm"></i>
                                </div>
                                <input type="number" id="propiedad-precio" name="precio" required
                                    class="focus:ring-emerald-500 focus:border-emerald-500 block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 dark:text-gray-200">
                            </div>
                        </div>

                        <div class="flex-1">
                            <label for="propiedad-moneda"
                                class="block text-sm font-medium text-gray-700 dark:text-gray-300">Moneda</label>
                            <select id="propiedad-moneda" name="moneda" required
                                class="focus:ring-emerald-500 focus:border-emerald-500 block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 dark:text-gray-200">
                                <option value="PEN">Soles (PEN)</option>
                                <option value="USD">Dólares (USD)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="space-y-3">
                    <div>
                        <label for="propiedad-area_terreno"
                            class="block text-sm font-medium text-gray-700 dark:text-gray-300">Área de Terreno</label>
                        <div class="relative rounded-md shadow-sm">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i class="fas fa-ruler-combined text-gray-400 text-sm"></i>
                            </div>
                            <input type="text" id="propiedad-area_terreno" name="area_terreno"
                                class="focus:ring-emerald-500 focus:border-emerald-500 block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 dark:text-gray-200">
                        </div>
                    </div>

                    <div>
                        <label for="propiedad-nivel"
                            class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nivel/Piso</label>
                        <input type="number" id="propiedad-nivel" name="nivel"
                            class="focus:ring-emerald-500 focus:border-emerald-500 block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 dark:text-gray-200">
                    </div>

                    <div>
                        <label for="propiedad-tipo_operacion"
                            class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tipo de Operación</label>
                        <select id="propiedad-tipo_operacion" name="tipo_operacion" required
                            class="focus:ring-emerald-500 focus:border-emerald-500 block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 dark:text-gray-200">
                            <option value="Venta">Venta</option>
                            <option value="Alquiler">Alquiler</option>
                            <option value="Alquiler con opción a compra">Alquiler con opción a compra</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Sección de ambientes -->
            <div class="mt-5">
                <label for="propiedad-ambiente"
                    class="block text-sm font-medium text-gray-700 dark:text-gray-300">Descripción / Ambientes</label>
                <textarea id="propiedad-ambiente" name="ambiente" rows="4"
                    class="focus:ring-emerald-500 focus:border-emerald-500 block w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 dark:text-gray-200"
                    placeholder="Ejemplo: 1er Piso: Sala, Cocina; 2do Piso: 3 Dormitorios"></textarea>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-500">Describe los ambientes separando pisos con
                    punto y coma (;)</p>
            </div>

            <!-- Sección de imágenes -->
            <div class="mt-5">
                <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Imágenes</label>

                <!-- Dropzone para subir imágenes -->
                <div id="dropzone-propiedad"
                    class="border-2 border-dashed border-gray-300 dark:border-gray-600 rounded-lg p-3 cursor-pointer hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors duration-150">
                    <div class="text-center space-y-1">
                        <svg class="mx-auto h-10 w-10 text-gray-400" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z">
                            </path>
                        </svg>
                        <p class="text-sm text-gray-600 dark:text-gray-400">Arrastra imágenes o haz clic para
                            seleccionar</p>
                        <p class="text-xs text-gray-500 dark:text-gray-500">Formatos: JPG, PNG, GIF, WEBP (Max. 5MB)</p>
                    </div>
                    <input type="file" id="imagenes-upload-propiedad" name="imagenes_upload[]" multiple accept="image/*"
                        class="hidden">
                </div>

                <!-- Vista Previa de Imágenes -->
                <div id="preview-imagenes-propiedad" class="grid grid-cols-3 sm:grid-cols-4 md:grid-cols-5 gap-2 mt-2">
                    <!-- Las imágenes se cargarán de manera dinámica -->
                </div>
            </div>

            <!-- Botón de guardar -->
            <div class="mt-5 pt-4 border-t border-gray-200 dark:border-gray-700 flex justify-end">
                <button type="submit"
                    class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition duration-150">
                    <i class="fas fa-save mr-2"></i> Guardar
                </button>
            </div>
        </form>
    </div>
</div>