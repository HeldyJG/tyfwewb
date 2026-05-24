<?php
function getCount($conn, $table){
    $query = "SELECT COUNT(*) as count FROM " . $table;
    $stmt = $conn->prepare($query);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row['count'];
}
function sanitize($input){
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');  // Sanitizar las entradas para evitar XSS
}

// Gestionar cargas de imágenes con carpetas organizadas
function handleImageUploads($files, $folder = 'general') {
    if (empty($files['name'][0])) return [];

    $uploadDir = UPLOAD_DIR . $folder . '/'; // Crear directorio específico para la sección
    !file_exists($uploadDir) && mkdir($uploadDir, 0755, true);
    
    $uploadedImages = [];
    
    foreach ($files['name'] as $key => $name) {
        $fileTmp = $files['tmp_name'][$key];
        $fileSize = $files['size'][$key];
        $fileType = $files['type'][$key];

        if (!in_array($fileType, ALLOWED_TYPES) || $fileSize > MAX_FILE_SIZE) continue; // Validar tipo de archivo y tamaño

        $fileInfo = pathinfo($name);// Obtener información del archivo
        $filePath = $uploadDir . $name;
        
        for ($counter = 1; file_exists($filePath); $counter++) { // Verificar duplicados y agregar sufijo numérico si es necesario
            $filePath = $uploadDir . "{$fileInfo['filename']}_{$counter}.{$fileInfo['extension']}";
        }
        move_uploaded_file($fileTmp, $filePath) && $uploadedImages[] = $filePath;
    }
    
    return $uploadedImages;
}
// Manejar la carga de una sola imagen en el directorio general
function handleSingleImageUpload($file, $folder = 'general') { //
    $uploadDir = UPLOAD_DIR . $folder . '/'; -// Crear directorio específico para la sección
    !file_exists($uploadDir) && mkdir($uploadDir, 0755, true); // Verificar si el directorio existe, si no, crearlo

    if (!in_array($file['type'], ALLOWED_TYPES)) return false;
    if ($file['size'] > MAX_FILE_SIZE) return false; // Validar tamaño del archivo

    $fileInfo = pathinfo($file['name']);
    $filePath = $uploadDir . $file['name'];

    for ($counter = 1; file_exists($filePath); $counter++) {
        $filePath = $uploadDir . "{$fileInfo['filename']}_{$counter}.{$fileInfo['extension']}"; // Verificar duplicados y agregar sufijo numérico si es necesario
    }

    return move_uploaded_file($file['tmp_name'], $filePath) ? $filePath : false;
}
// Procesar datos a json de forma segura
function processJsonData($jsonString, $fallbackDelimiter = ',') {
    if (empty($jsonString)) return [];// Retornar un array vacío si la cadena está vacía
    
    return json_decode($jsonString, true) 
           ?? array_filter(array_map('trim', explode($fallbackDelimiter, $jsonString)));// Intentar decodificar JSON, si falla, usar delimitador de respaldo
}

function deleteImageFile($imagePath) {
    if (empty($imagePath)) return false;
    
    // Normalizar la ruta y verificar que está dentro del directorio permitido
    $baseDir = realpath(UPLOAD_DIR);
    $targetPath = realpath($imagePath);
    
    // Verificar que el archivo está dentro del directorio base
    if ($targetPath === false || strpos($targetPath, $baseDir) !== 0) {
        error_log("✗ Intento de eliminar archivo fuera del directorio permitido: $imagePath");
        return false;
    }
    
    // Verificar que es un archivo (no directorio) y que existe
    if (!is_file($targetPath)) {
        error_log("✗ El path no es un archivo o no existe: $targetPath");
        return false;
    }
    
    // Intentar eliminar
    if (unlink($targetPath)) {
        error_log("✓ Imagen eliminada: $targetPath");
        return true;
    }
    
    error_log("✗ Error al eliminar imagen (permisos?): $targetPath");
    return false;
}

function normalizeDirectoryName($name) { // Normalizar nombres de directorios para evitar problemas con caracteres especiales y espacios
    static $replacements = [
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ā' => 'a', 'ã' => 'a',
        'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e', 'ē' => 'e',
        'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i', 'ī' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'ō' => 'o', 'õ' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u', 'ū' => 'u',
        'ñ' => 'n', 'ç' => 'c', ' ' => '-', '_' => '-', '/' => '-', '\\' => '-',
        '.' => '', ',' => '', ';' => '', ':' => '', '!' => '', '?' => '',
        '(' => '', ')' => '', '[' => '', ']' => '', '{' => '', '}' => '',
        '"' => '', "'" => '', '&' => 'y', '+' => 'mas'
    ];

    $normalized = preg_replace( //Eliminar caracteres no permitidos y normalizar espacios
        ['/[^a-z0-9\-]/', '/-+/'],
        ['', '-'],
        strtr(strtolower($name), $replacements)
    );
    return $normalized ? trim($normalized, '-') : 'sin-nombre';
}

// Función para crear directorio de forma segura
function createDirectorySafe($path, $permissions = 0755) { 
    if (file_exists($path)) return true;
    
    $result = mkdir($path, $permissions, true); // Crear directorio con permisos específicos y recursivamente si es necesario
    error_log(($result ? "✓" : "✗") . " Directorio " . ($result ? "creado" : "error al crear") . ": $path");
    
    return $result;
}

// Función para crear estructura de carpetas basada en BD
function createDatabaseDirectoryStructure($conn) {
    $baseUploadDir = UPLOAD_DIR;
    try {
        // Crear estructura para propiedades
        $tiposInmueble = $conn->query("SELECT DISTINCT tipo_inmueble FROM propiedades WHERE tipo_inmueble IS NOT NULL"
        )->fetchAll(PDO::FETCH_COLUMN);

        foreach ($tiposInmueble as $tipo) {
            $tipoDir = $baseUploadDir . 'propiedades/' . normalizeDirectoryName($tipo) . '/';
            createDirectorySafe($tipoDir);

            $stmt = $conn->prepare(
                "SELECT nombre 
                 FROM propiedades 
                 WHERE tipo_inmueble = :tipo"
            );
            $stmt->execute([':tipo' => $tipo]);

            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $propiedadNombre) {
                createDirectorySafe($tipoDir . normalizeDirectoryName($propiedadNombre) . '/');
            }
        }

        error_log("✓ Estructura de directorios creada exitosamente");
        return true;
    } catch (PDOException $e) {
        error_log("✗ Error al crear estructura de directorios: " . $e->getMessage());
        return false;
    }
}

// Función para obtener ruta de directorio específico
function getSpecificUploadPath($table, $projectName = null, $categoryName = null, $propertyType = null, $propertyName = null) { // Obtener ruta de directorio específica basada en la jerarquía
    $basePath = UPLOAD_DIR . $table . '/';

    return match ($table) {
        'proyecto', 'asesor', 'asesores' => $basePath, // Proyectos y asesores tienen su propia carpeta base
        
        'categoria_proyecto' => match (true) {
            $projectName && $categoryName => $basePath . normalizeDirectoryName($projectName) . '/' . normalizeDirectoryName($categoryName) . '/', // Categorías de proyectos tienen subcarpetas por proyecto y categoría
            $categoryName => $basePath . normalizeDirectoryName($categoryName) . '/',
            default => $basePath
        },
        
        'propiedades' => $propertyType 
            ? $basePath . normalizeDirectoryName($propertyType) . '/' . ($propertyName ? normalizeDirectoryName($propertyName) . '/' : '') // Propiedades tienen subcarpetas por tipo y nombre  
            : $basePath,
            
        default => $basePath
    };
}

// Actualizar función handleImageUploads para usar estructura jerárquica
function handleImageUploadsHierarchical($files, $table, $projectName = null, $categoryName = null, $propertyType = null, $propertyName = null) {
    $uploadedImages = [];
    $uploadDir = getSpecificUploadPath($table, $projectName, $categoryName, $propertyType, $propertyName);
    
    createDirectorySafe($uploadDir); // Crear directorio específico basado en la jerarquía

    if (empty($files['name'][0])) return $uploadedImages;

    foreach ($files['name'] as $key => $name) { // Iterar sobre cada archivo cargado
        $fileTmp = $files['tmp_name'][$key]; 
        $fileSize = $files['size'][$key];
        $fileType = $files['type'][$key];

        if (!in_array($fileType, ALLOWED_TYPES) || $fileSize > MAX_FILE_SIZE) continue; // Validar tipo de archivo y tamaño

        $fileInfo = pathinfo($name);
        $filePath = $uploadDir . $name;
        
        for ($counter = 1; file_exists($filePath); $counter++) { // Verificar duplicados y agregar sufijo numérico si es necesario
            $filePath = $uploadDir . "{$fileInfo['filename']}_{$counter}.{$fileInfo['extension']}";
        }

        move_uploaded_file($fileTmp, $filePath) && $uploadedImages[] = $filePath;
    }

    return $uploadedImages;
}

// actualizar funcion de manera compleja para manejar la carga de una sola imagen en la jerarquía
function handleSingleImageUploadHierarchical($file, $table, $projectName = null, $categoryName = null, $propertyType = null, $propertyName = null) {
    $uploadDir = getSpecificUploadPath($table, $projectName, $categoryName, $propertyType, $propertyName); // Obtener ruta de directorio específica basada en la jerarquía
    createDirectorySafe($uploadDir);

    if (!in_array($file['type'], ALLOWED_TYPES)) return false;
    if ($file['size'] > MAX_FILE_SIZE) return false; // Validar tamaño del archivo

    $fileInfo = pathinfo($file['name']);
    $filePath = $uploadDir . $file['name'];

    for ($counter = 1; file_exists($filePath); $counter++) { // Verificar duplicados y agregar sufijo numérico si es necesario
        $filePath = $uploadDir . "{$fileInfo['filename']}_{$counter}.{$fileInfo['extension']}";
    }

    return move_uploaded_file($file['tmp_name'], $filePath) ? $filePath : false;
}
