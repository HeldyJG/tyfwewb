<!-- Modal - Ver asesor -->
<div id="modal-ver-asesor" class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm hidden flex justify-center items-center z-30 p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-md">
        <div class="bg-gradient-to-r from-emerald-600 to-emerald-500 px-6 py-4 rounded-t-xl flex justify-between items-center">
            <h2 class="text-xl font-bold text-white" id="modal-ver-asesor-title">Ver Asesor</h2>
            <button onclick="cerrarModal('ver-asesor')" class="text-white hover:text-emerald-200 transition-all duration-200 ease-in-out transform hover:scale-110 focus:outline-none focus:ring-2 focus:ring-white focus:ring-opacity-50 p-1 rounded-full">
                <i class="fas fa-times"></i>
            </button>
        </div>
        <div class="p-6">
            <div class="flex items-center justify-center mb-6" id="ver-asesor-imagenes">
                <!-- La imagen se cargará aquí dinámicamente -->
            </div>
            <div class="text-center mb-6">
                <h3 class="text-xl font-semibold text-gray-800 dark:text-gray-200 mb-1" id="ver-asesor-nombre"></h3>
                <p class="text-emerald-600 dark:text-emerald-400 font-medium" id="ver-asesor-cargo"></p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg">
                <div class="flex items-center mb-2">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900 flex items-center justify-center text-emerald-600 dark:text-emerald-300 mr-3">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Teléfono</p>
                        <p class="font-medium text-gray-800 dark:text-gray-200" id="ver-asesor-telefono"></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>