<!-- Modal - Ver Categoría -->
<div id="modal-ver-categoria" class="fixed inset-0 bg-black/70 hidden flex justify-center items-center z-50 p-4 backdrop-blur-sm transition-opacity duration-300">
    <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-xl w-full max-w-4xl max-h-[95vh] overflow-hidden flex flex-col">
        <div class="bg-gradient-to-r from-emerald-700 to-emerald-600 px-6 py-4 flex justify-between items-center border-b border-emerald-800/20">
            <div class="flex items-center space-x-3">
                <div class="p-2 rounded-lg bg-white/10 backdrop-blur-sm">
                    <i class="fas fa-tags text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-white" id="modal-ver-categoria-title">Detalles de Categoría</h2>
                    <p class="text-emerald-100 text-sm font-medium">Información completa de la categoría</p>
                </div>
            </div>
            <button onclick="cerrarModal('ver-categoria')" class="p-2 rounded-full hover:bg-white/10 transition-all">
                <i class="fas fa-times text-white text-lg"></i>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto p-6">
            <div class="p-6 space-y-8">
                <div class="grid grid-cols-1">
                    <div class="flex justify-center">
                        <div class="flex flex-col space-y-3 text-center">
                            <h3 class="text-2xl font-bold text-gray-800 dark:text-white mb-3" id="ver-categoria-nombre"></h3>
                            <div class="flex items-center space-x-3">
                                <div class="p-2 rounded-lg bg-emerald-100/50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400">
                                    <i class="fas fa-project-diagram"></i>
                                </div>
                                <div>
                                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Proyecto asociado:</p>
                                    <p class="font-medium text-gray-800 dark:text-white" id="ver-categoria-proyecto"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="space-y-5">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center space-x-2">
                            <i class="fas fa-images text-emerald-600"></i>
                            <span>Galería de Imágenes</span>
                        </h3>
                    </div>
                    <div id="ver-categoria-imagenes" class="grid grid-cols-1 sm:grid-cols-1 gap-4"></div>
                        <!-- La imagen se cargará aquí dinámicamente -->
                </div>
            </div>
        </div>
    </div>
</div>