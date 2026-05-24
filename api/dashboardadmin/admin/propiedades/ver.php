<!-- Modal - Ver propiedad -->
<div id="modal-ver-propiedad"
    class="fixed inset-0 bg-black/70 hidden flex justify-center items-center z-50 p-4 backdrop-blur-sm transition-opacity duration-300">
    <div
        class="bg-white dark:bg-gray-900 rounded-2xl shadow-xl w-full max-w-5xl max-h-[95vh] overflow-hidden flex flex-col">
        <div
            class="bg-gradient-to-r from-emerald-700 to-emerald-600 px-6 py-4 flex justify-between items-center border-b border-emerald-800/20">
            <div class="flex items-center space-x-3">
                <div class="p-2 rounded-lg bg-white/10 backdrop-blur-sm">
                    <i class="fas fa-home text-white text-lg"></i>
                </div>
                <div>
                    <h2 class="text-xl font-bold text-white" id="modal-ver-propiedad-title">Detalles de Propiedad</h2>
                    <p class="text-emerald-100 text-sm font-medium">Información completa de la propiedad</p>
                </div>
            </div>
            <button onclick="cerrarModal('ver-propiedad')" class="text-white hover:text-emerald-200 transition-all duration-200 ease-in-out transform hover:scale-110 focus:outline-none focus:ring-2 focus:ring-white focus:ring-opacity-50 p-1 rounded-full">
                <i class="fas fa-times text-white text-lg"></i>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto">
            <div class="p-6 space-y-8">
                <div class="grid grid-cols-1">
                    <div class="flex justify-center">
                        <div class="flex flex-col space-y-3 text-center">
                            <h1 class="text-2xl font-bold text-gray-800 dark:text-white" id="ver-propiedad-nombre"></h1>
                            <div class="flex justify-center flex-wrap gap-2">
                                <span id="ver-propiedad-tipo" class="px-3 py-1.5 rounded-full text-xs font-semibold bg-emerald-100/80 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-100"></span>
                                <span id="ver-propiedad-operacion" class="px-3 py-1.5 rounded-full text-xs font-semibold bg-blue-100/80 text-blue-800 dark:bg-blue-900/50 dark:text-blue-100"></span>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Detalles -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-gray-50 dark:bg-gray-800 rounded-xl p-4 border border-gray-200 dark:border-gray-700">
                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-1">Valor de la propiedad</p>
                        <p class="text-2xl font-bold text-emerald-600 dark:text-emerald-400" id="ver-propiedad-precio">
                        </p>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                        <div class="flex items-center space-x-3">
                            <div
                                class="p-2 rounded-lg bg-emerald-100/50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Ubicación</p>
                                <p class="font-medium text-gray-800 dark:text-white" id="ver-propiedad-ubicacion"></p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                        <div class="flex items-center space-x-3">
                            <div
                                class="p-2 rounded-lg bg-emerald-100/50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400">
                                <i class="fas fa-ruler-combined"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Área construida</p>
                                <p class="font-medium text-gray-800 dark:text-white" id="ver-propiedad-area"></p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 border border-gray-200 dark:border-gray-700">
                        <div class="flex items-center space-x-3">
                            <div
                                class="p-2 rounded-lg bg-emerald-100/50 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400">
                                <i class="fas fa-building"></i>
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Nivel/Piso</p>
                                <p class="font-medium text-gray-800 dark:text-white" id="ver-propiedad-nivel"></p>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- Sección de ambientes -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center space-x-2">
                            <i class="fas fa-door-open text-emerald-600"></i>
                            <span>Ambientes</span>
                        </h3>
                    </div>
                    <div id="ver-propiedad-ambientes" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 xl:grid-cols-6 gap-4 p-2"></div>
                </div>

                <!-- Galería de imágenes -->
                <div class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-lg font-semibold text-gray-800 dark:text-white flex items-center space-x-2">
                            <i class="fas fa-images text-emerald-600"></i>
                            <span>Galería de Imágenes</span>
                        </h3>
                    </div>
                    <div id="ver-propiedad-imagenes" class="grid grid-cols-1 sm:grid-cols-1 gap-4">
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>