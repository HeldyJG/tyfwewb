<?php
require_once 'includes/init.php';
require_once 'includes/functions.php';
require_once 'includes/db_operations.php';

session_start();

// Verificar autenticación
if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit;
}

// Verificar rol si es necesario (opcional)
if ($_SESSION['usuario']['rol'] !== 'administrador') {
    header('Location: login.php?error=acceso');
    exit;
}
// obtener parametro de la url para determinar la sección actual
$current_section = isset($_GET['section']) ? $_GET['section'] : 'dashboard';

// obtener datos de todas las secciones
try {
    // obtener asesores
    $sql_asesores = "SELECT * FROM asesor";
    $stmt_asesores = $conn->query($sql_asesores);
    $asesores = $stmt_asesores->fetchAll(PDO::FETCH_ASSOC);

    // obtener categorias por el nombre del proyecto
    $sql_categorias = "SELECT cp.*, p.nombre as proyecto_nombre 
                      FROM categoria_proyecto cp 
                      JOIN proyecto p ON cp.proyecto_id = p.id";
    $stmt_categorias = $conn->query($sql_categorias);
    $categorias = $stmt_categorias->fetchAll(PDO::FETCH_ASSOC);

    // obtener proyectos
    $sql_proyectos = "SELECT * FROM proyecto";
    $stmt_proyectos = $conn->query($sql_proyectos);
    $proyectos = $stmt_proyectos->fetchAll(PDO::FETCH_ASSOC);

    // obtener propiedades
    $sql_propiedades = "SELECT * FROM propiedades";
    $stmt_propiedades = $conn->query($sql_propiedades);
    $propiedades = $stmt_propiedades->fetchAll(PDO::FETCH_ASSOC);

    // obtener clientes
    $sql_clientes = "SELECT * FROM clientes";
    $stmt_clientes = $conn->query($sql_clientes);
    $clientes = $stmt_clientes->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    $error_message = "Error de base de datos: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="es">
<!-- Header-->
<?php include 'admin/layout/header.php'; ?>
<div class="max-w-7xl mx-auto px-2 sm:px-4 lg:px-8 py-4 md:py-6">
    <!-- mensaje de error -->
    <?php if (isset($error_message)): ?>
        <div
            class="mb-6 bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded-md dark:bg-red-900/20 dark:text-red-400 dark:border-red-500">
            <div class="flex items-start">
                <div class="flex-shrink-0">
                    <i class="fas fa-exclamation-circle text-red-500 text-xl"></i>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium"><?php echo $error_message; ?></p>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4 md:mb-6 space-y-3 md:space-y-0">
        <div id="dashboardSearchWrapper" class="relative w-full md:w-96 <?php echo $current_section !== 'dashboard' ? 'hidden' : ''; ?>">
            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                <i class="fas fa-search text-gray-400"></i>
            </div>
            <input type="text" id="search" aria-busy=""
                class="block w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-700 rounded-md shadow-sm focus:ring-emerald-500 focus:border-emerald-500 bg-white dark:bg-gray-800 dark:text-gray-200"
                placeholder="Buscar en proyectos, categorías, propiedades, clientes...">
            <div id="search-results"
                class="hidden absolute z-10 mt-1 w-full bg-white dark:bg-gray-800 shadow-lg rounded-md max-h-96 overflow-y-auto border border-gray-200 dark:border-gray-700">
            </div>
        </div>
        <div id="section-actions" class="flex space-x-2 md:space-x-3 <?php echo $current_section !== 'dashboard' ? 'hidden' : ''; ?>">
            <a href="../generar_reporte.php" onclick="generarReporte('<?php echo $current_section; ?>'); return false;" class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-2 md:px-4 md:py-2 rounded-lg flex items-center text-sm md:text-base transition-colors">
                <i class="fas fa-file-excel mr-1 md:mr-2"></i> Cliente & Asesor
            </a>
        </div>
    </div>

    <div class="bg-white dark:bg-gray-800 shadow rounded-lg overflow-hidden">
        <!-- Dashboard -->
        <?php include 'admin/dashboard.php'; ?>

        <!-- proyectos -->
        <?php include 'admin/proyectos/index.php'; ?>

        <!-- Categorias -->
        <?php include 'admin/categorias/index.php'; ?>

        <!-- Propiedades -->
        <?php include 'admin/propiedades/index.php'; ?>

        <!-- Asesores -->
        <?php include 'admin/asesores/index.php'; ?>

        <!-- Clientes -->
        <?php include 'admin/client/index.php'; ?>
    </div>
</div>
</main>
</div>

<!-- Modales generales -->
<?php include 'admin/modals/proyecto_modal.php'; ?>
<?php include 'admin/modals/categoria_modal.php'; ?>
<?php include 'admin/modals/propiedad_modal.php'; ?>
<?php include 'admin/modals/asesor_modal.php'; ?>
<?php include 'admin/modals/actividad_modal.php'; ?>

<script>const currentSection = "<?php echo $current_section; ?>";</script>
<script src="assets/js/dashboard.js"></script>
</body>

</html>