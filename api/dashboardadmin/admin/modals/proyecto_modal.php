<!-- Modal de Proyecto -->
<div id="modal-proyecto" class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm hidden flex justify-center items-center z-30 p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-md">
        <div class="bg-gradient-to-r from-emerald-600 to-emerald-500 px-6 py-4 rounded-t-xl flex justify-between items-center">
            <h2 class="text-xl font-bold text-white" id="modal-proyecto-title">Añadir Proyecto</h2>
            <button onclick="cerrarModal('proyecto')"class="text-white hover:text-emerald-200 transition-all duration-200 ease-in-out transform hover:scale-110 focus:outline-none focus:ring-2 focus:ring-white focus:ring-opacity-50 p-1 rounded-full">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <form id="form-proyecto" method="POST" action="" class="p-6" enctype="multipart/form-data">
            <input type="hidden" name="action" value="guardar_proyecto">
            <input type="hidden" id="proyecto-id" name="id">
            <input type="hidden" id="proyecto-imagenes" name="imagen">
            <input type="hidden" id="imagen-eliminada" name="imagen_eliminada" value="0">
            
            <div class="space-y-4">
                <div>
                    <label for="proyecto-nombre" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Nombre del Proyecto:</label>
                    <div class="mt-1 relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-project-diagram text-gray-400"></i>
                        </div>
                        <input type="text" id="proyecto-nombre" name="nombre" required class="focus:ring-emerald-500 focus:border-emerald-500 block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-700 rounded-md bg-white dark:bg-gray-800 dark:text-gray-200">
                    </div>
                </div>

                <div>
                    <label for="proyecto-url" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">URL del Proyecto</label>
                    <div class="mt-1 relative rounded-md shadow-sm">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-link text-gray-400"></i>
                        </div>
                        <input type="text" id="proyecto-url" name="url" class="focus:ring-emerald-500 focus:border-emerald-500 block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-700 rounded-md bg-white dark:bg-gray-800 dark:text-gray-200"
                            placeholder="t_propio.html">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Imagen del Proyecto</label>
                    <div id="dropzone-proyecto" class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 dark:border-gray-700 border-dashed rounded-md cursor-pointer hover:border-emerald-500 transition-colors">
                        <div class="space-y-1 text-center">
                            <div id="preview-imagenes-proyecto" class="flex justify-center"></div>
                            <div class="flex text-sm text-gray-600 dark:text-gray-400">
                                <label class="relative cursor-pointer">
                                    <span class="text-emerald-600 dark:text-emerald-400 font-medium">Subir una imagen</span>
                                    <input id="imagenes-upload-proyecto" name="imagen_upload" type="file" class="sr-only" accept="image/*">
                                </label>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                PNG, JPG, GIF hasta 2MB
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6 flex justify-end space-x-3">
                <button type="submit"
                    class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-emerald-600 hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-emerald-500">
                    <i class="fas fa-save mr-2"></i> Guardar
                </button>
            </div>
        </form>
    </div>
</div>