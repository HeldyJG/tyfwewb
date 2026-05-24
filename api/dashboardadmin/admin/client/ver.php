<!-- Modal - Ver cliente -->
<div id="modal-ver-cliente" class="fixed inset-0 bg-black bg-opacity-50 backdrop-blur-sm hidden flex justify-center items-center z-30 p-4">
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-2xl w-full max-w-md">
        <div class="bg-gradient-to-r from-emerald-600 to-emerald-500 px-6 py-4 rounded-t-xl flex justify-between items-center">
            <h2 class="text-xl font-bold text-white" id="modal-ver-cliente-title">Ver Cliente</h2>
            <button onclick="cerrarModal('ver-cliente')" class="text-white hover:text-emerald-200 transition-all duration-200 ease-in-out transform hover:scale-110 focus:outline-none focus:ring-2 focus:ring-white focus:ring-opacity-50 p-1 rounded-full">
                <i class="fas fa-times text-white text-lg"></i>
            </button>
        </div>
        <div class="p-6 overflow-y-auto max-h-[calc(90vh-80px)]">
            <div class="flex items-center justify-center mb-6">
                <div class="w-24 h-24 rounded-full bg-emerald-100 dark:bg-emerald-900 flex items-center justify-center text-emerald-600 dark:text-emerald-300">
                    <i class="fas fa-user text-4xl"></i>
                </div>
            </div>
            <div class="text-center mb-6">
                <h3 class="text-xl font-semibold text-gray-800 dark:text-gray-200 mb-1">
                    <span id="ver-cliente-nombre-completo"></span>
                </h3>
                <p class="text-gray-600 dark:text-gray-400">DNI: <span id="ver-cliente-dni"></span></p>
            </div>
            <div class="bg-gray-50 dark:bg-gray-700 p-4 rounded-lg space-y-4">
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900 flex items-center justify-center text-emerald-600 dark:text-emerald-300 mr-3">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Teléfono</p>
                        <p class="font-medium text-gray-800 dark:text-gray-200" id="ver-cliente-telefono"></p>
                    </div>
                </div>
                <div class="flex items-center">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900 flex items-center justify-center text-emerald-600 dark:text-emerald-300 mr-3">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Correo</p>
                        <p class="font-medium text-gray-800 dark:text-gray-200" id="ver-cliente-correo"></p>
                    </div>
                </div>
                <div class="flex items-start">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900 flex items-center justify-center text-emerald-600 dark:text-emerald-300 mr-3">
                        <i class="fas fa-tag"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Tipo de Consulta</p>
                        <p class="font-medium text-gray-800 dark:text-gray-200" id="ver-cliente-tipo-consulta"></p>
                    </div>
                </div>
                <div class="flex items-start">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900 flex items-center justify-center text-emerald-600 dark:text-emerald-300 mr-3">
                        <i class="fas fa-comment"></i>
                    </div>
                    <div class="flex-1">
                        <p class="text-sm text-gray-500 dark:text-gray-400">Mensaje</p>
                        <div class="bg-white dark:bg-gray-800 p-3 rounded border border-gray-200 dark:border-gray-600 mt-1 max-h-32 overflow-y-auto">
                            <p class="text-gray-800 dark:text-gray-200 text-sm" id="ver-cliente-mensaje"></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
