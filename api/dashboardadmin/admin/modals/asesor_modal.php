<!-- Modal Asesor -->
<div id="modal-asesor" class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm hidden flex justify-center items-start z-50 p-4 overflow-y-auto">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-md max-h-[90vh] overflow-hidden flex flex-col my-8">
        <div class="bg-gradient-to-r from-emerald-600 to-emerald-500 px-6 py-4 flex justify-between items-center shrink-0">
            <h2 class="text-xl font-bold text-white" id="modal-asesor-title">Añadir Asesor</h2>
            <button onclick="cerrarModal('asesor')" class="text-white hover:text-emerald-200 transition-all duration-200 ease-in-out transform hover:scale-110 focus:outline-none focus:ring-2 focus:ring-white focus:ring-opacity-50 p-1 rounded-full">
                <i class="fas fa-times text-lg"></i>
            </button>
        </div>

        <!-- Contenido de Formulario -->
        <form id="form-asesor" method="POST" action="" class="p-6 overflow-y-auto" enctype="multipart/form-data">
            <input type="hidden" name="action" value="guardar_asesor">
            <input type="hidden" id="asesor-id" name="id">
            <input type="hidden" id="asesor-imagenes" name="imagen">
            <input type="hidden" id="imagen-eliminada" name="imagen_eliminada" value="0">

            <div class="space-y-5">
                <div class="space-y-1">
                    <label for="asesor-nombre" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nombre Completo</label>
                    <div class="relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-user text-gray-400 text-sm"></i>
                        </div>
                        <input type="text" id="asesor-nombre" name="nombre" required oninput="this.value = this.value.replace(/[^A-Za-zÁÉÍÓÚáéíóúÑñ\s]/g, '')" class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 dark:text-gray-200 focus:ring-emerald-500 focus:border-emerald-500 transition duration-150">
                    </div>
                </div>
                <div class="space-y-1">
                    <label for="asesor-cargo" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Cargo</label>
                    <div class="relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-briefcase text-gray-400 text-sm"></i>
                        </div>
                        <input type="text" id="asesor-cargo" name="cargo" required oninput="this.value = this.value.replace(/[^A-Za-zÁÉÍÓÚáéíóúÑñ\s]/g, '')" class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 dark:text-gray-200 focus:ring-emerald-500 focus:border-emerald-500 transition duration-150">
                    </div>
                </div>
                <div class="space-y-1">
                    <label for="asesor-telefono" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Teléfono</label>
                    <div class="relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-phone text-gray-400 text-sm"></i>
                        </div>
                        <input type="text" id="asesor-telefono" name="telefono" required oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 9);" pattern="[0-9]{9}" title="Ingrese exactamente 9 dígitos numéricos" class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md bg-white dark:bg-gray-700 dark:text-gray-200 focus:ring-emerald-500 focus:border-emerald-500 transition duration-150">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Imagen de Asesor</label>
                    <div id="dropzone-asesor" class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 dark:border-gray-700 border-dashed rounded-md cursor-pointer hover:border-emerald-500 transition-colors">
                        <div class="space-y-1 text-center">
                            <div id="preview-imagenes-asesor" class="flex justify-center"></div>
                            <div class="flex text-sm text-gray-600 dark:text-gray-400">
                                <label class="relative cursor-pointer">
                                    <span class="text-emerald-600 dark:text-emerald-400 font-medium">Subir una imagen</span>
                                    <input type="file" id="imagenes-upload-asesor" name="imagen_upload" accept="image/*" class="hidden">
                                </label>
                            </div>
                          <p class="text-xs text-gray-500 dark:text-gray-400">PNG, JPG, GIF hasta 2MB</p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-gray-200 dark:border-gray-700 flex justify-end space-x-3">
                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500 transition duration-150">
                    <i class="fas fa-save mr-2"></i> Guardar
                </button>
            </div>
        </form>
    </div>
</div>
