<?php
ob_start(); // Captura cualquier output inesperado (warnings, notices) antes del JSON
require_once __DIR__ . '/../config/conexion.php';
header('Content-Type: application/json');
ob_clean(); // Descarta cualquier output acumulado antes de enviar JSON

// Función para obtener todos los proyectos
function obtenerProyectos($conn) {
    // La tabla se llama 'categoria_proyecto' y tiene: id, nombre, url, imagen
    $stmt = $conn->query("SELECT id, nombre, url, imagen FROM categoria_proyecto");
    $proyectos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($proyectos as &$proyecto) {
        // Las rutas en BD son como: /proyectos/techo_propio/techo_propio.webp
        // Los archivos reales están en: uploads/categoria_proyecto/techo-propio/...
        // Intentar construir la ruta correcta
        $imagen = $proyecto['imagen'];
        
        if (!empty($imagen) && strpos($imagen, 'http') !== 0) {
            // Convertir /proyectos/techo_propio/... → uploads/categoria_proyecto/techo-propio/...
            // Extraer el nombre de la carpeta (segundo segmento de la ruta)
            $partes = explode('/', trim($imagen, '/'));
            // partes[0] = 'proyectos', partes[1] = 'techo_propio', partes[2] = 'techo_propio.webp'
            if (count($partes) >= 2) {
                $carpeta = str_replace('_', '-', $partes[1]); // techo_propio → techo-propio
                $rutaBase = '/TF/api/dashboardadmin/uploads/categoria_proyecto/' . $carpeta . '/';
                
                // Buscar la primera imagen disponible en esa carpeta
                $dirFisico = __DIR__ . '/../../api/dashboardadmin/uploads/categoria_proyecto/' . $carpeta . '/';
                $primeraImg = null;
                
                if (is_dir($dirFisico)) {
                    // Buscar en subcarpetas (sub-proyectos)
                    $subDirs = glob($dirFisico . '*', GLOB_ONLYDIR);
                    foreach ($subDirs as $subDir) {
                        $imgs = glob($subDir . '/*.webp');
                        if (!empty($imgs)) {
                            $nombreSubDir = basename($subDir);
                            $nombreImg = basename($imgs[0]);
                            $primeraImg = $rutaBase . $nombreSubDir . '/' . $nombreImg;
                            break;
                        }
                    }
                }
                
                $proyecto['imagen'] = $primeraImg ?? '/TF/assets/img/imagenotfound.webp';
            } else {
                $proyecto['imagen'] = '/TF/assets/img/imagenotfound.webp';
            }
        } elseif (empty($imagen)) {
            $proyecto['imagen'] = '/TF/assets/img/imagenotfound.webp';
        }
    }
    
    return $proyectos;
}

// Función para obtener los sub-proyectos (tabla 'proyectos') de una categoría, con sus imágenes
function obtenerCategoriasProyectos($conn, $proyecto_id = null) {
    // 'proyectos' son los sub-proyectos dentro de cada categoria_proyecto
    $sql = "SELECT p.id, p.nombre, p.ubicacion, p.cat_proy_id AS proyecto_id
            FROM proyectos p
            WHERE 1=1";
    
    $params = [];
    
    if ($proyecto_id !== null) {
        $sql .= " AND p.cat_proy_id = ?";
        $params[] = $proyecto_id;
    }
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $categorias = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Obtener imágenes para cada sub-proyecto desde 'proyecto_imagen'
    foreach ($categorias as $key => $categoria) {
        $stmt = $conn->prepare("SELECT ruta_imagen FROM proyecto_imagen WHERE proyectos_id = ?");
        $stmt->execute([$categoria['id']]);
        $imagenes = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        
        // Las rutas en BD son como: /proyectos/techo_propio/ribera_i/img1.webp
        // Los archivos reales están en: uploads/categoria_proyecto/techo-propio/ribera-i/img1.webp
        $baseDir = __DIR__ . '/../../api/dashboardadmin/uploads/categoria_proyecto/';
        
        $imagenes = array_map(function($ruta) {
            if (strpos($ruta, 'http') === 0) return $ruta;
            if (strpos($ruta, '/TF') === 0) return $ruta;
            
            // Convertir /proyectos/cat_nombre/sub_nombre/img.webp
            // → /TF/api/dashboardadmin/uploads/categoria_proyecto/cat-nombre/sub-nombre/img.webp
            $partes = explode('/', trim($ruta, '/'));
            if (count($partes) >= 4 && $partes[0] === 'proyectos') {
                $cat     = str_replace('_', '-', $partes[1]);
                $sub     = str_replace('_', '-', $partes[2]);
                $archivo = $partes[3];
                return '/TF/api/dashboardadmin/uploads/categoria_proyecto/' . $cat . '/' . $sub . '/' . $archivo;
            }
            
            return '/TF/api/dashboardadmin' . $ruta;
        }, $imagenes);
        
        // Filtrar imágenes que no existen físicamente en disco
        $imagenes = array_filter($imagenes, function($urlImg) use ($baseDir) {
            // Extraer la ruta relativa desde /TF/api/dashboardadmin/uploads/categoria_proyecto/
            $prefix = '/TF/api/dashboardadmin/uploads/categoria_proyecto/';
            if (strpos($urlImg, $prefix) === 0) {
                $relativa = substr($urlImg, strlen($prefix));
                return file_exists($baseDir . $relativa);
            }
            return true; // URLs externas o rutas no mapeadas: dejar pasar
        });
        $imagenes = array_values($imagenes); // reindexar
        
        // Poner img1 primero si existe (ya no hay portada.webp)
        usort($imagenes, function($a, $b) {
            // img1.webp antes que img2.webp, etc.
            preg_match('/img(\d+)/', basename($a), $mA);
            preg_match('/img(\d+)/', basename($b), $mB);
            $nA = isset($mA[1]) ? (int)$mA[1] : 999;
            $nB = isset($mB[1]) ? (int)$mB[1] : 999;
            return $nA - $nB;
        });
        
        $categorias[$key]['imagenes'] = $imagenes;
    }
    
    return $categorias;
}

// Función para crear archivos HTML para cada proyecto
function crearArchivosProyectos($proyectos, $conn) {
    $baseDir = __DIR__ . '/../../vistas/proyectos/';
    
    // Crear directorio si no existe
    if (!file_exists($baseDir)) {
        mkdir($baseDir, 0777, true);
    }
    
    foreach ($proyectos as $proyecto) {
        // Obtener categorías específicas para este proyecto
        $categoriasProyecto = obtenerCategoriasProyectos($conn, $proyecto['id']);
        
        $htmlContent = generarHTML($proyecto, $categoriasProyecto);
        $filePath = $baseDir . $proyecto['url'];
        
        // Siempre escribir el archivo, sobrescribiendo si existe
        file_put_contents($filePath, $htmlContent);
    }
}

// Función para generar el contenido HTML de un proyecto
function generarHTML($proyecto, $categoriasProyecto) {
    $titulo = htmlspecialchars($proyecto['nombre']);
    $proyectoId = $proyecto['id'];
    $apiPath = '/TF/api/cat-proy/cat-proy-ctrl.php';
    return <<<HTML
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="utf-8" />
            <meta content="width=device-width, initial-scale=1.0" name="viewport" />
            <title>{$titulo} - Proyectos</title>
            <link rel="icon" type="image/x-icon" href="/TF/assets/img/tyf.ico">
            <link rel="stylesheet" href="/TF/assets/css/global.css">
            <link rel="stylesheet" href="/TF/assets/css/proyectos.css">
            <script src="https://cdn.tailwindcss.com/3.4.16"></script>
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@fortawesome/fontawesome-free@6.4.0/css/all.min.css?v=6.4.0">
        </head>
        <body class="font-sans bg-gradient-to-br from-gray-100 to-gray-50 text-gray-800 overflow-x-hidden">
            <div id="nav-container"></div>

            <div class="proy-title py-8 md:py-12 text-center">
                <h1 class="wotm">{$titulo}</h1>
                <p class="text-lg text-gray-600 mt-4 max-w-2xl mx-auto px-4">Explora nuestros proyectos residenciales y descubre la excelencia en cada detalle.</p>
            </div>
        
            <div id="categorias-container" class="flex flex-wrap justify-center gap-8 mt-8 mx-auto max-w-7xl px-4 pb-16"></div>

            <!-- Modal de imágenes -->
            <div id="img-cont" class="hidden fixed inset-0 bg-black bg-opacity-80 flex items-center justify-center z-50 backdrop-blur-sm transition-opacity duration-300">
                <div class="relative w-full max-w-6xl mx-4">
                    <div class="flex justify-center mb-4">
                        <span id="img-counter" class="image-counter text-white text-lg px-4 py-1 rounded-full">1 / 3</span>
                    </div>
                    
                    <div class="bg-[#2d332e] bg-opacity-70 rounded-xl p-2 md:p-4 shadow-2xl border border-gray-700">
                        <img id="main-img" class="modal-image mx-auto" src="" alt="Imagen del proyecto" loading="eager"/>
                    </div>
                    
                    <button id="prevImgBtn" class="nav-btn absolute left-2 md:left-4 top-1/2 transform -translate-y-1/2 bg-black bg-opacity-50 text-white rounded-full w-10 h-10 md:w-12 md:h-12 flex items-center justify-center hover:bg-opacity-70" onclick="changeImg(-1)">
                        <i class="fas fa-chevron-left text-xl md:text-2xl"></i>
                    </button>
                    
                    <button id="nextImgBtn" class="nav-btn absolute right-2 md:right-4 top-1/2 transform -translate-y-1/2 bg-black bg-opacity-50 text-white rounded-full w-10 h-10 md:w-12 md:h-12 flex items-center justify-center hover:bg-opacity-70" onclick="changeImg(1)">
                        <i class="fas fa-chevron-right text-xl md:text-2xl"></i>
                    </button>
                </div>
                
                <button class="close-button absolute top-4 right-4 bg-red-500 text-white rounded-full w-10 h-10 flex items-center justify-center hover:bg-red-600 transition-transform duration-300 hover:rotate-90" onclick="closeImgCont()">
                    <i class="fas fa-times text-lg"></i>
                </button>
            </div>

            <div id="contacto-container"></div>
            <div id="footer-container"></div>

            <script src="/TF/assets/js/reut.js"></script>

            <script>
                // Datos globales
                let appData = {
                    categorias: [],
                    proyectoId: {$proyectoId}
                };
                // Variables para el modal de imágenes
                let currentImgIndex = 0;
                let currentCategoryIndex = null;
                let imgArray = [];
                
                // Cargar datos del proyecto via fetch
                async function cargarDatos() {
                    try {
                        const response = await fetch(`{$apiPath}?proyecto_id={$proyectoId}`);
                        if (!response.ok) throw new Error(`Error HTTP! estado: \${response.status}`);
                        
                        const data = await response.json();
                        
                        if (data.error) {
                            throw new Error(data.error);
                        }
                        
                        appData.categorias = data.categorias || [];
                        renderizarCategorias(appData.categorias);
                        
                        // Mostrar mensaje si el formulario se completó
                        if (data.formCompleted) {
                            showFormSuccess();
                        }
                    } catch (error) {
                        console.error('Error al cargar los datos:', error);
                        mostrarError();
                    }
                }
                
                // Mostrar error en la interfaz
                function mostrarError() {
                    const container = document.getElementById('categorias-container');
                    if (container) {
                        container.innerHTML = `
                            <div class="col-span-3 text-center py-12">
                                <div class="text-red-500 text-lg font-medium mb-2">Error al cargar los datos</div>
                                <p class="text-gray-600">Por favor, inténtalo de nuevo más tarde.</p>
                                <button onclick="cargarDatos()" class="mt-4 px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition">
                                    Reintentar
                                </button>
                            </div>
                        `;
                    }
                }
                
                // Renderizar categorías en el DOM
                function renderizarCategorias(categorias) {
                    const container = document.getElementById('categorias-container');
                    if (!container) return;
                    
                    if (!categorias || categorias.length === 0) {
                        container.innerHTML = `
                            <div class="col-span-3 text-center py-12">
                                <div class="text-gray-500 text-lg">No hay categorías disponibles para este proyecto.</div>
                            </div>
                        `;
                        return;
                    }
                    
                    let html = '';
                    categorias.forEach((categoria, index) => {
                        const nombre = categoria.nombre || 'Categoría sin nombre';
                        const imagenes = Array.isArray(categoria.imagenes) ? categoria.imagenes : [];
                        const id = categoria.id || index;
                        const firstImage = imagenes.length > 0 ? imagenes[0] : '/TF/assets/img/imagenotfound.webp';
                        const countText = imagenes.length > 1 ? `\${imagenes.length} imágenes` : '1 imagen';
                        
                        html += `
                            <div class="category-item-wrapper w-full sm:w-[calc(50%-16px)] lg:w-[calc(33.333%-21px)] max-w-sm px-2">
                                <div class="category-item bg-white rounded-xl overflow-hidden shadow-md w-full flex flex-col h-full">
                                    <div class="relative pt-[70%] overflow-hidden">
                                        <img src="\${firstImage}" alt="\${nombre}" loading="lazy" 
                                            onerror="this.src='/TF/assets/img/imagenotfound.webp'" 
                                            class="absolute top-0 left-0 w-full h-full object-cover transition-transform duration-500 hover:scale-105"/>
                                        <button class="absolute inset-0 bg-black bg-opacity-30 flex items-center justify-center opacity-0 hover:opacity-100 transition-opacity duration-300" 
                                                onclick="openImgCont(\${id}, \${index})">
                                            <span class="bg-white text-gray-800 px-4 py-2 rounded-full font-medium flex items-center">
                                                <i class="fas fa-eye mr-2"></i> Ver galería
                                            </span>
                                        </button>
                                        \${imagenes.length > 0 ? `
                                        <span class="absolute bottom-3 right-3 bg-white bg-opacity-90 text-gray-800 px-3 py-1 rounded-full text-sm font-medium shadow-sm">
                                            <i class="fas fa-images mr-1"></i> \${countText}
                                        </span>
                                        ` : ''}
                                    </div>
                                    <div class="p-5 flex-grow">
                                        <h3 class="text-xl font-bold text-gray-800 mb-2 text-center">\${nombre}</h3>
                                    </div>
                                </div>
                            </div>
                        `;
                    });
                    
                    container.innerHTML = html;
                }
                
                // Funciones para el modal de imágenes
                function openImgCont(categoryId, categoryIndex) {
                    try {
                        const categoria = appData.categorias[categoryIndex];
                        if (!categoria) throw new Error("Categoría no encontrada");
                        
                        imgArray = Array.isArray(categoria.imagenes) ? categoria.imagenes : [];
                        if (imgArray.length === 0) {
                            alert("No hay imágenes disponibles para esta categoría");
                            return;
                        }
                        
                        currentImgIndex = 0;
                        currentCategoryIndex = categoryIndex;
                        updateImgCont();
                        
                        const modal = document.getElementById('img-cont');
                        modal.classList.remove('hidden');
                        modal.style.opacity = '0';
                        setTimeout(() => { modal.style.opacity = '1' }, 10);
                        
                        // Precargar imágenes
                        preloadImages(imgArray);
                    } catch (error) {
                        console.error("Error al abrir imágenes:", error);
                        alert("Error al cargar las imágenes");
                    }
                }
                
                function closeImgCont() {
                    const modal = document.getElementById('img-cont');
                    modal.style.opacity = '0';
                    setTimeout(() => { modal.classList.add('hidden') }, 300);
                    currentCategoryIndex = null;
                    imgArray = [];
                }
                
                function updateImgCont() {
                    if (!imgArray[currentImgIndex]) return;
                    
                    const mainImg = document.getElementById('main-img');
                    const counter = document.getElementById('img-counter');
                    
                    // Ocultar imagen actual inmediatamente
                    mainImg.style.opacity = '0';
                    mainImg.style.transition = 'opacity 0.3s ease';
                    
                    // Crear una nueva imagen para precargar
                    const newImg = new Image();
                    newImg.onload = function() {
                        // Cuando la nueva imagen está cargada, hacer el cambio
                        mainImg.src = this.src;
                        mainImg.onerror = function() {
                            this.src = '/TF/assets/img/imagenotfound.webp';
                        };
                        
                        // Mostrar la nueva imagen suavemente
                        setTimeout(() => {
                            mainImg.style.opacity = '1';
                        }, 50);
                    };
                    newImg.src = imgArray[currentImgIndex];
                    
                    counter.textContent = `\${currentImgIndex + 1} / \${imgArray.length}`;
                }
                
                let isChanging = false;

                function changeImg(direction) {
                    if (isChanging) return;
                    
                    isChanging = true;
                    currentImgIndex = (currentImgIndex + direction + imgArray.length) % imgArray.length;
                    
                    updateImgCont();
                    
                    // Permitir nuevo cambio después de 300ms
                    setTimeout(() => {
                        isChanging = false;
                    }, 300);
                }
                
                // Precargar imágenes para mejor performance
                function preloadImages(images) {
                    images.forEach(src => {
                        const img = new Image();
                        img.src = src;
                    });
                }
                
                // Mostrar mensaje de éxito al enviar formulario
                function showFormSuccess() {
                    const toast = document.createElement('div');
                    toast.className = 'fixed bottom-4 right-4 bg-green-500 text-white px-6 py-3 rounded-lg shadow-lg flex items-center animate-fade-in-up';
                    toast.innerHTML = `
                        <i class="fas fa-check-circle mr-2"></i>
                        <span>¡Tu mensaje se ha enviado con éxito!</span>
                    `;
                    
                    document.body.appendChild(toast);
                    
                    setTimeout(() => {
                        toast.classList.add('animate-fade-out-down');
                        setTimeout(() => toast.remove(), 500);
                    }, 5000);
                }
                
                // Inicialización
                document.addEventListener('DOMContentLoaded', function() {
                    // Manejar eventos del teclado para el modal
                    document.addEventListener('keydown', function(e) {
                        const modal = document.getElementById('img-cont');
                        if (!modal.classList.contains('hidden')) {
                            if (e.key === 'ArrowLeft') changeImg(-1);
                            if (e.key === 'ArrowRight') changeImg(1);
                            if (e.key === 'Escape') closeImgCont();
                        }
                    });
                    
                    // Cargar datos iniciales
                    cargarDatos();
                });
            </script>
        </body>
        </html>
    HTML;
}
//Determina si la solicitud viene de una página de proyecto individual
function esPaginaProyectoIndividual() {
    // Verificar la URL de referencia
    if (isset($_SERVER['HTTP_REFERER'])) {
        $referer = parse_url($_SERVER['HTTP_REFERER'], PHP_URL_PATH);
        return strpos($referer, '/proyectos/') !== false;
    }
    
    // Si no hay referer, verificar el parámetro proyecto_id
    return isset($_GET['proyecto_id']);
}
// Función principal
function main() {
    global $conn; 
    try {
        // Obtener proyectos
        $proyectos = obtenerProyectos($conn);
        
        // Crear archivos HTML para cada proyecto (pasar $conn en lugar de $categorias)
        crearArchivosProyectos($proyectos, $conn);
        
        // Determinar qué datos devolver según la página de origen
        if (isset($_GET['proyecto_id'])) {
            // CASO A: Petición desde página individual de proyecto (necesita categorías)
            $categorias = obtenerCategoriasProyectos($conn, $_GET['proyecto_id']);
            echo json_encode(['categorias' => $categorias]);
        } else {
            // CASO B: Petición desde menú de navegación (necesita proyectos)
            echo json_encode(['proyectos' => $proyectos]);
        }
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Error de base de datos: ' . $e->getMessage()]);
    }
}
// Ejecutar la función principal
main();
?>