<?php
ob_start(); // Captura cualquier output inesperado (warnings, notices) antes del JSON
require_once __DIR__ . '/../config/conexion.php';

header('Content-Type: application/json');
ob_clean(); // Descarta cualquier output acumulado antes de enviar JSON

// Función principal que se ejecuta automáticamente
function generatePropertyPage($conn) {
    try {
        // Obtener datos necesarios
        $propiedades = obtenerPropiedades($conn);
        $filtros = obtenerValoresFiltros($conn);
        
        // Obtener relaciones entre filtros
        $stmt = $conn->query("SELECT DISTINCT tipo_inmueble, tipo_operacion, distrito FROM propiedades");
        $filtros['relaciones'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Formatear precios
        foreach ($propiedades as &$propiedad) {
            $propiedad['precio_formateado'] = formatPrice($propiedad['precio'], $propiedad['moneda']);
            $propiedad['area_formateada'] = formatArea($propiedad['area_terreno']);
        }
        unset($propiedad);
        
        // Preparar datos para JS - Usar JSON_HEX_APOS y JSON_HEX_QUOT para evitar problemas con comillas
        $filtros['tipos_inmueble_json'] = json_encode($filtros['tipos_inmueble'], JSON_HEX_APOS | JSON_HEX_QUOT);
        $filtros['operaciones_json'] = json_encode($filtros['operaciones'], JSON_HEX_APOS | JSON_HEX_QUOT);
        $filtros['distritos_json'] = json_encode($filtros['distritos'], JSON_HEX_APOS | JSON_HEX_QUOT);
        $filtros['relaciones_json'] = json_encode($filtros['relaciones'], JSON_HEX_APOS | JSON_HEX_QUOT);
        $propiedades_json = json_encode($propiedades, JSON_HEX_APOS | JSON_HEX_QUOT);
        
        // Generar y guardar HTML
        $html = generateHtmlContent($propiedades, $filtros, $propiedades_json);
        $filePath = __DIR__ . '/../../vistas/propiedades.html';
        
        // Crear directorio si no existe
        $directory = dirname($filePath);
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        
        if (file_put_contents($filePath, $html)) {
            // Retornar también los tipos de inmueble para el menú
            $tiposOrdenados = obtenerTiposOrdenados($conn);
            return [
                'success' => true, 
                'message' => 'HTML generado correctamente',
                'tipos_inmueble' => $tiposOrdenados
            ];
        } else {
            throw new Exception('Error al guardar el archivo HTML');
        }
        
    } catch (PDOException $e) {
        http_response_code(500);
        return ['error' => 'Error de base de datos: ' . $e->getMessage(), 'success' => false];
    } catch (Exception $e) {
        http_response_code(400);
        return ['error' => $e->getMessage(), 'success' => false];
    }
}

// Obtener tipos de inmueble ordenados para el menú
function obtenerTiposOrdenados($conn) {
    $stmt = $conn->query("
        SELECT tipo_inmueble, COUNT(*) as count 
        FROM propiedades 
        GROUP BY tipo_inmueble 
        ORDER BY count DESC, tipo_inmueble ASC
    ");
    $tipos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $tipos_inmueble = array_column($tipos, 'tipo_inmueble');

    // Ordenar con tipos prioritarios primero
    $orderedTypes = [];
    $priorityTypes = ['casa', 'departamento', 'terreno'];
    
    foreach ($priorityTypes as $type) {
        if (in_array($type, $tipos_inmueble)) {
            $orderedTypes[] = $type;
        }
    }
    
    // Agregar los demás tipos en orden alfabético
    foreach ($tipos_inmueble as $type) {
        if (!in_array($type, $priorityTypes) && !in_array($type, $orderedTypes)) {
            $orderedTypes[] = $type;
        }
    }

    return $orderedTypes;
}

// Función para formatear precios
function formatPrice($price, $currency) {
    return $currency === 'USD' 
        ? '$' . number_format($price, 2, '.', ',') 
        : 'S/' . number_format($price, 2, '.', ',');
}

function formatArea($area) {
    return $area ? number_format($area, 0) . ' m²' : 'No especificado';
}

// Obtener propiedades con sus imágenes
function obtenerPropiedades($conn) {
    $stmt = $conn->query("SELECT * FROM propiedades ORDER BY 
                         CASE tipo_inmueble 
                             WHEN 'casa' THEN 1 
                             WHEN 'departamento' THEN 2 
                             ELSE 3 
                         END,
                         CASE tipo_operacion
                             WHEN 'venta' THEN 1
                             WHEN 'alquiler' THEN 2
                             ELSE 3
                         END");
    $propiedades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($propiedades as &$propiedad) {
        $stmt = $conn->prepare("SELECT ruta_imagen FROM propiedad_imagen WHERE propiedad_id = ?");
        $stmt->execute([$propiedad['id']]);
        $imagenes = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        
        // Rutas en BD: /propiedades/casa/la_victoria/img1.webp
        // Archivos reales: uploads/propiedades/casa/la-victoria/img1.webp
        $uploadsBase = __DIR__ . '/../../api/dashboardadmin/uploads/propiedades/';
        
        $imagenes = array_map(function($ruta) {
            if (strpos($ruta, 'http') === 0) return $ruta;
            if (strpos($ruta, '/TF') === 0) return $ruta;
            
            // Convertir /propiedades/tipo/nombre/img.webp
            // → /TF/api/dashboardadmin/uploads/propiedades/tipo/nombre-con-guiones/img.webp
            $partes = explode('/', trim($ruta, '/'));
            if (count($partes) >= 4 && $partes[0] === 'propiedades') {
                $tipo    = $partes[1];
                $nombre  = str_replace('_', '-', $partes[2]);
                $archivo = $partes[3];
                return '/TF/api/dashboardadmin/uploads/propiedades/' . $tipo . '/' . $nombre . '/' . $archivo;
            }
            
            return '/TF/api/dashboardadmin' . $ruta;
        }, $imagenes);
        
        // Filtrar imágenes que no existen físicamente en disco
        $prefix = '/TF/api/dashboardadmin/uploads/propiedades/';
        $imagenes = array_filter($imagenes, function($urlImg) use ($uploadsBase, $prefix) {
            if (strpos($urlImg, $prefix) === 0) {
                $relativa = substr($urlImg, strlen($prefix));
                return file_exists($uploadsBase . $relativa);
            }
            return true;
        });
        $imagenes = array_values($imagenes);
        
        // Separar imagen principal (img_p) del resto
        $imagenPrincipal = '';
        $otrasImagenes = [];
        
        foreach ($imagenes as $imagen) {
            if (strpos($imagen, 'img_p') !== false) {
                $imagenPrincipal = $imagen;
            } else {
                $otrasImagenes[] = $imagen;
            }
        }
        
        // Si no hay imagen principal, tomar la primera disponible
        if (empty($imagenPrincipal)) {
            $imagenPrincipal = $imagenes[0] ?? '/TF/assets/img/imagenotfound.webp';
            $otrasImagenes = array_slice($imagenes, 1);
        }
        
        // Ordenar: imagen principal primero, luego las demás
        $propiedad['imagen_principal'] = $imagenPrincipal;
        $propiedad['otras_imagenes'] = $otrasImagenes;
    }
    
    return $propiedades;
}

// Obtener valores únicos para filtros
function obtenerValoresFiltros($conn) {
    $filtros = [
        'tipos_inmueble' => [],
        'operaciones' => [],
        'distritos' => []
    ];
    
    $stmt = $conn->query("SELECT DISTINCT tipo_inmueble FROM propiedades ORDER BY 
                         CASE tipo_inmueble 
                             WHEN 'casa' THEN 1 
                             WHEN 'departamento' THEN 2 
                             WHEN 'terreno' THEN 3 
                             ELSE 4 
                         END,
                         tipo_inmueble ASC");
    $filtros['tipos_inmueble'] = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    
    $stmt = $conn->query("SELECT DISTINCT tipo_operacion FROM propiedades ORDER BY 
                         CASE tipo_operacion
                             WHEN 'venta' THEN 1
                             WHEN 'alquiler' THEN 2
                             ELSE 3
                         END");
    $filtros['operaciones'] = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    
    $stmt = $conn->query("SELECT DISTINCT distrito FROM propiedades ORDER BY distrito ASC");
    $filtros['distritos'] = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    
    return $filtros;
}

// Generar contenido HTML usando heredoc
function generateHtmlContent($propiedades, $filtros, $propiedades_json) {
    // Preparar variables para el heredoc
    $tipos_inmueble_json = str_replace("'", "\\'", $filtros['tipos_inmueble_json']);
    $operaciones_json = str_replace("'", "\\'", $filtros['operaciones_json']);
    $distritos_json = str_replace("'", "\\'", $filtros['distritos_json']);
    $relaciones_json = str_replace("'", "\\'", $filtros['relaciones_json']);
    $propiedades_json = str_replace("'", "\\'", $propiedades_json);
    
    $html = <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta content="" name="keywords">
    <meta content="" name="description">
    <title>Propiedades</title>
    <script src="https://cdn.tailwindcss.com/3.4.16"></script>
    <link rel="icon" type="image/x-icon" href="/TF/assets/img/tyf.ico">
    <link rel="stylesheet" href="/TF/assets/css/global.css"/>
    <link type="text/css" rel="stylesheet" href="/TF/assets/css/propiedades.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css"/>
    <script>
        // Datos para los filtros - Disponibles globalmente para reut.js
        window.filtrosData = {
            tiposInmueble: {$tipos_inmueble_json},
            operaciones: {$operaciones_json},
            distritos: {$distritos_json},
            relaciones: {$relaciones_json}
        };
        
        // Función global para que reut.js pueda acceder a los tipos de inmueble
        window.getTiposInmueble = function() {
            return window.filtrosData.tiposInmueble;
        };
    </script>
</head>
<body class="font-sans bg-gradient-to-br from-gray-100 to-gray-50 text-gray-800 overflow-x-hidden">
    <div id="nav-container"></div>

    <form id="filtroForm" class="w-full py-4 px-4 sm:px-6">
        <div class="flex flex-col sm:flex-row gap-4 sm:gap-2 md:gap-4">
            <!-- Select Tipo Inmueble -->
            <div class="relative w-full sm:w-auto md:w-full">
                <select name="tipo_inmueble" id="tipoInmueble" class="appearance-none pl-4 pr-8 py-2 bg-white text-black border border-gray-300 rounded-lg hover:border-[#37c8b2] focus:border-[#37c8b2] focus:ring-1 focus:ring-[#a8e7de] transition-colors cursor-pointer w-full">
                    <option value="">Todos los Inmuebles</option>
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                    <i class="fas fa-chevron-down text-[#37c8b2]"></i>
                </div>
            </div>

            <!-- Select Operación -->
            <div class="relative w-full sm:w-auto md:w-full">
                <select name="operacion" id="tipoOperacion" class="appearance-none pl-4 pr-8 py-2 bg-white text-black border border-gray-300 rounded-lg hover:border-[#37c8b2] focus:border-[#37c8b2] focus:ring-1 focus:ring-[#a8e7de] transition-colors cursor-pointer w-full">
                    <option value="">Todas las Operaciones</option>
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                    <i class="fas fa-chevron-down text-[#37c8b2]"></i>
                </div>
            </div>

            <!-- Select Distrito -->
            <div class="relative w-full sm:w-auto md:w-full">
                <select name="distrito" id="distrito" class="appearance-none pl-4 pr-8 py-2 bg-white text-black border border-gray-300 rounded-lg hover:border-[#37c8b2] focus:border-[#37c8b2] focus:ring-1 focus:ring-[#a8e7de] transition-colors cursor-pointer w-full">
                    <option value="">Todos los distritos</option>
                </select>
                <div class="absolute inset-y-0 right-0 flex items-center pr-2 pointer-events-none">
                    <i class="fas fa-chevron-down text-[#37c8b2]"></i>
                </div>
            </div>

            <div class="relative w-full sm:w-auto">
                <button type="submit" class="flex items-center justify-center px-4 py-2 bg-[#37c8b2] text-white border border-[#37c8b2] rounded-lg hover:bg-[#2da797] transition-colors w-full sm:w-auto">
                    <span class="sm:hidden md:inline">Buscar</span>
                    <i class="fas fa-search sm:ml-0 md:ml-2"></i>
                </button>
            </div>
        </div>
    </form>

    <div class="flex flex-col items-center">
        <h1 id="tituloResultados" class="wotm text-3xl sm:text-4xl md:text-5xl lg:text-6xl xl:text-7xl px-4">Nuestras propiedades</h1>
        <p id="subtituloResultados" class="text-lg md:text-2xl text-[#0b9c67] mt-2">Encuentra la propiedad de tus sueños</p>
    </div>

    <div id="resultadosContainer" class="propisel py-8">
        <!-- Carrusel que se muestra cuando no hay filtros -->
        <figure id="carruselPropiedades" class="tarjetas mb-4">
            <div class="tarjetas__contenido">
                <div class="tarjetas__elemento inibreath">
                    <img src="/TF/assets/img/noria/noria-1.webp" alt="Imagen de Casa-Mall">
                </div>
                <div class="tarjetas__elemento">
                    <img src="/TF/assets/img/noria/noria-2.webp" alt="Imagen de Casa-Vista-Alegre">
                </div>
                <div class="tarjetas__elemento">
                    <img src="/TF/assets/img/noria/noria-3.webp" alt="Imagen de Departamentos-Monterrico-2">
                </div>
                <div class="tarjetas__elemento">
                    <img src="/TF/assets/img/noria/noria-4.webp" alt="Imagen de Departamentos-Monterrico-4">
                </div>
                <div class="tarjetas__elemento">
                    <img src="/TF/assets/img/noria/noria-5.webp" alt="Imagen de Departamentos-Monterrico-6">
                </div>
                <div class="tarjetas__elemento">
                    <img src="/TF/assets/img/noria/noria-6.webp" alt="Imagen de Departamentos-Monterrico-9">
                </div>
            </div>
        </figure>

        <!-- Contenedor para resultados de búsqueda (oculto inicialmente) -->
        <div id="propiedadesFiltradas" class="hidden">
            <div id="propiedadesLista" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-1"></div>
            <div id="paginacion" class="flex justify-center mt-8 mb-12 hidden"></div>
            <div id="sinResultados" class="text-center mt-16 mb-32 hidden">
                <p class="text-xl text-gray-600">No se encontraron propiedades con los filtros seleccionados.</p>
                <button onclick="resetFiltros()" class="mt-4 inline-block bg-[#37c8b2] text-white px-6 py-3 rounded-lg hover:bg-[#2da797] transition-colors">
                    Ver todas las propiedades
                </button>
            </div>
        </div>
    </div>

    <!-- Modal de detalles -->
    <div id="modalDetalles" class="fixed inset-0 bg-black bg-opacity-50 hidden z-[1003] overflow-y-auto">
        <div class="bg-white rounded-lg w-11/12 md:w-4/5 lg:w-2/3 mx-auto my-10 p-6 relative max-h-[90vh]">
            <span id="closeModal" class="absolute top-4 right-4 cursor-pointer text-gray-500 hover:text-gray-800 text-2xl">
                <i class="fas fa-times"></i>
            </span>
            <div class="flex flex-col md:flex-row gap-6 pl-10">
                <div class="w-full md:w-1/2">
                    <div id="carousel" class="relative h-full">
                        <div class="aspect-w-16 aspect-h-9 overflow-hidden rounded-lg flex items-center justify-center w-full h-[400px]">
                            <img id="modalImage" src="/TF/assets/img/imagenotfound.webp" alt="imgProp" class="w-full h-auto max-h-[400px] object-contain mx-auto rounded-lg">
                        </div>
                        <div class="flex justify-center mt-4 space-x-4">
                            <button id="prevImage" class="bg-[#37c8b2] text-white rounded-full w-14 h-14 flex items-center justify-center hover:bg-[#2da797] transition-colors shadow-lg">
                                <i class="fas fa-chevron-left text-xl"></i>
                            </button>
                            <button id="nextImage" class="bg-[#37c8b2] text-white rounded-full w-14 h-14 flex items-center justify-center hover:bg-[#2da797] transition-colors shadow-lg">
                                <i class="fas fa-chevron-right text-xl"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="hidden md:block w-[1px] bg-black mx-6"></div>
                <div class="w-full md:w-1/2">
                    <h2 id="modalNombre" class="text-2xl font-bold text-[#37c8b2] mb-4"></h2>
                    <div class="space-y-4">
                        <p id="modalPrecio" class="text-lg text-black"> </p>
                        <p id="modalUbicacion" class="text-lg text-black"></p>
                        <p id="modalArea" class="text-lg text-black"></p>
                        <p id="modalNivel" class="text-lg text-black"></p>
                        <div class="mt-6">
                            <h3 class="text-xl font-semibold mb-2">Ambientes</h3>
                            <div id="modalAmbientes" class="space-y-2 max-h-[200px] overflow-y-auto pl-2"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="contacto-container"></div>
    <div id="footer-container"></div>

    <script src="/TF/assets/js/reut.js"></script>

    <script>
        // Datos de las propiedades
        const propiedadesData = {$propiedades_json};
        const propiedadesPorPagina = 9;
        let paginaActual = 1;
        let propiedadesFiltradas = [];

        // Inicializar selects
        function inicializarSelects() {
            const tipoInmuebleSelect = document.getElementById("tipoInmueble");
            const tipoOperacionSelect = document.getElementById("tipoOperacion");
            const distritoSelect = document.getElementById("distrito");
            
            // Llenar selects iniciales
            window.filtrosData.tiposInmueble.forEach(tipo => {
                const option = document.createElement("option");
                option.value = tipo;
                option.textContent = tipo.charAt(0).toUpperCase() + tipo.slice(1);
                tipoInmuebleSelect.appendChild(option);
            });
            
            window.filtrosData.operaciones.forEach(op => {
                const option = document.createElement("option");
                option.value = op;
                option.textContent = op.charAt(0).toUpperCase() + op.slice(1);
                tipoOperacionSelect.appendChild(option);
            });
            
            window.filtrosData.distritos.forEach(distrito => {
                const option = document.createElement("option");
                option.value = distrito;
                option.textContent = distrito;
                distritoSelect.appendChild(option);
            });
            
            // Manejar cambios en los selects
            tipoInmuebleSelect.addEventListener("change", actualizarOperaciones);
            tipoOperacionSelect.addEventListener("change", actualizarDistritos);
        }
        
        // Actualizar opciones de operación basado en tipo de inmueble seleccionado
        function actualizarOperaciones() {
            const tipoInmueble = document.getElementById("tipoInmueble").value;
            const tipoOperacionSelect = document.getElementById("tipoOperacion");
            
            // Limpiar y agregar opción por defecto
            tipoOperacionSelect.innerHTML = "<option value=''>Todas las Operaciones</option>";
            
            if (tipoInmueble) {
                // Obtener operaciones disponibles para el tipo de inmueble seleccionado
                const operaciones = window.filtrosData.relaciones
                    .filter(item => item.tipo_inmueble === tipoInmueble)
                    .map(item => item.tipo_operacion)
                    .filter((value, index, self) => self.indexOf(value) === index);
                
                operaciones.forEach(op => {
                    const option = document.createElement("option");
                    option.value = op;
                    option.textContent = op.charAt(0).toUpperCase() + op.slice(1);
                    tipoOperacionSelect.appendChild(option);
                });
            } else {
                // Mostrar todas las operaciones si no hay tipo de inmueble seleccionado
                window.filtrosData.operaciones.forEach(op => {
                    const option = document.createElement("option");
                    option.value = op;
                    option.textContent = op.charAt(0).toUpperCase() + op.slice(1);
                    tipoOperacionSelect.appendChild(option);
                });
            }
            
            // Resetear distrito
            actualizarDistritos();
        }
        
        // Actualizar opciones de distrito basado en tipo de inmueble y operación seleccionados
        function actualizarDistritos() {
            const tipoInmueble = document.getElementById("tipoInmueble").value;
            const tipoOperacion = document.getElementById("tipoOperacion").value;
            const distritoSelect = document.getElementById("distrito");
            
            // Limpiar y agregar opción por defecto
            distritoSelect.innerHTML = "<option value=''>Todos los distritos</option>";
            
            if (tipoInmueble || tipoOperacion) {
                // Filtrar distritos basado en selecciones
                let distritosFiltrados = window.filtrosData.relaciones;
                
                if (tipoInmueble) {
                    distritosFiltrados = distritosFiltrados.filter(item => item.tipo_inmueble === tipoInmueble);
                }
                
                if (tipoOperacion) {
                    distritosFiltrados = distritosFiltrados.filter(item => item.tipo_operacion === tipoOperacion);
                }
                
                // Obtener distritos únicos
                const distritos = [...new Set(distritosFiltrados.map(item => item.distrito))];
                
                distritos.forEach(distrito => {
                    const option = document.createElement("option");
                    option.value = distrito;
                    option.textContent = distrito;
                    distritoSelect.appendChild(option);
                });
            } else {
                // Mostrar todos los distritos si no hay filtros
                window.filtrosData.distritos.forEach(distrito => {
                    const option = document.createElement("option");
                    option.value = distrito;
                    option.textContent = distrito;
                    distritoSelect.appendChild(option);
                });
            }
        }
        
        // Actualizar URL con parámetros de filtro
        function actualizarURL() {
            const tipoInmueble = document.getElementById("tipoInmueble").value;
            const tipoOperacion = document.getElementById("tipoOperacion").value;
            const distrito = document.getElementById("distrito").value;
            
            const params = new URLSearchParams();
            
            if (tipoInmueble) params.set("tipo_inmueble", tipoInmueble);
            if (tipoOperacion) params.set("operacion", tipoOperacion);
            if (distrito) params.set("distrito", distrito);
            if (paginaActual > 1) params.set("pagina", paginaActual);
            
            const newURL = window.location.pathname + (params.toString() ? "?" + params.toString() : "");
            window.history.pushState({}, "", newURL);
        }
        
        // Filtrar propiedades
        function filtrarPropiedades() {
            const tipoInmueble = document.getElementById("tipoInmueble").value;
            const tipoOperacion = document.getElementById("tipoOperacion").value;
            const distrito = document.getElementById("distrito").value;
            
            propiedadesFiltradas = propiedadesData.filter(propiedad => {
                return (!tipoInmueble || propiedad.tipo_inmueble === tipoInmueble) &&
                    (!tipoOperacion || propiedad.tipo_operacion === tipoOperacion) &&
                    (!distrito || propiedad.distrito === distrito);
            });
            
            // Actualizar URL
            actualizarURL();
            
            // Actualizar UI
            actualizarResultados();
            
            // Mostrar u ocultar carrusel - SIEMPRE mostrar resultados cuando se hace búsqueda
            const carrusel = document.getElementById("carruselPropiedades");
            const resultados = document.getElementById("propiedadesFiltradas");
            
            // Siempre mostrar resultados cuando se presiona buscar
            carrusel.classList.add("hidden");
            resultados.classList.remove("hidden");
            
            // Actualizar título y subtítulo
            const titulo = document.getElementById("tituloResultados");
            const subtitulo = document.getElementById("subtituloResultados");
            
            titulo.textContent = "Resultados";
            
            const mensaje = [];
            if (tipoInmueble) {
                const tipoFormateado = tipoInmueble === "casa" ? "Casas" : 
                                      tipoInmueble === "departamento" ? "Departamentos" : 
                                      tipoInmueble === "terreno" ? "Terrenos" :
                                      tipoInmueble.charAt(0).toUpperCase() + tipoInmueble.slice(1) + "s";
                mensaje.push(tipoFormateado);
            }
            if (tipoOperacion) {
                mensaje.push("en " + tipoOperacion);
            }
            if (distrito) {
                mensaje.push("en " + distrito);
            }
            
            if (mensaje.length === 0) {
                subtitulo.textContent = "Mostrando todas las propiedades";
            } else {
                subtitulo.textContent = `Mostrando \${mensaje.join(" ")}`;
            }
            
            // Resetear a página 1
            paginaActual = 1;
            actualizarPaginacion();
        }
        
        // Actualizar lista de resultados
        function actualizarResultados() {
            const container = document.getElementById("propiedadesLista");
            const sinResultados = document.getElementById("sinResultados");
            
            if (propiedadesFiltradas.length === 0) {
                container.innerHTML = "";
                sinResultados.classList.remove("hidden");
                return;
            }
            
            sinResultados.classList.add("hidden");
            
            // Calcular propiedades para la página actual
            const inicio = (paginaActual - 1) * propiedadesPorPagina;
            const fin = inicio + propiedadesPorPagina;
            const propiedadesPagina = propiedadesFiltradas.slice(inicio, fin);
            
            // Generar HTML para las propiedades
            container.innerHTML = propiedadesPagina.map(propiedad => {
                const precioFormateado = propiedad.precio_formateado;
                const areaFormateada = propiedad.area_formateado;
                return `
                    <div class="bg-white shadow-xl rounded-lg overflow-hidden w-96 mx-auto mb-8 md:mb-16 outline outline-transparent hover:outline-[#37c8b2] hover:shadow-lg hover:shadow-[#37c8b2] transition-all duration-200 transform hover:scale-105">
                        <div class="overflow-hidden">
                            <img src="\${propiedad.imagen_principal}" alt="\${propiedad.nombre}" class="rounded-t-lg w-full h-48 object-cover" onerror="this.src='/TF/assets/img/imagenotfound.webp'">
                        </div>
                        <div class="p-4">
                            <h2 class="text-xl font-semibold text-black hover:text-[#37c8b2] cursor-pointer">
                                \${propiedad.tipo_inmueble.charAt(0).toUpperCase() + propiedad.tipo_inmueble.slice(1)} - \${propiedad.nombre}
                            </h2>
                            <div class="flex items-center justify-between mt-2">
                                <p class="dineros mr-4">
                                    \${precioFormateado}
                                </p>
                                <button class="bg-[#37c8b2] text-white rounded-lg px-4 py-2 flex items-center hover:bg-[#2da797] transition-colors" 
                                        onclick="mostrarDetalles(\${propiedad.id})">
                                    Ver más
                                    <i class="fas fa-plus ml-2"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                `;
            }).join("");
        }
        
        // Actualizar controles de paginación
        function actualizarPaginacion() {
            const paginacion = document.getElementById("paginacion");
            paginacion.className = "flex justify-center mt-8 mb-12 space-x-2 px-6 hidden"; 
            const totalPaginas = Math.ceil(propiedadesFiltradas.length / propiedadesPorPagina);
            
            if (totalPaginas <= 1) {
                paginacion.classList.add("hidden");
                return;
            }
            
            paginacion.classList.remove("hidden");
            
            let html = "";
            
            // Botón Primera página
            if (totalPaginas > 10 && paginaActual > 1) {
                html += `
                    <button onclick="cambiarPagina(1)" class="flex items-center justify-center px-4 h-10 text-lg rounded-lg text-[#37c8b2] border-2 border-[#37c8b2] hover:bg-[#98dbe3] hover:text-white transition-colors">
                        <i class="fas fa-angle-double-left"></i>
                    </button>
                `;
            }
            
            // Botón Anterior
            if (paginaActual > 1) {
                html += `
                    <button onclick="cambiarPagina(\${paginaActual - 1})" class="flex items-center justify-center px-4 h-10 text-lg rounded-lg text-[#37c8b2] border-2 border-[#37c8b2] hover:bg-[#98dbe3] hover:text-white transition-colors">
                        <i class="fas fa-angle-left"></i>
                    </button>
                `;
            }
            
            // Páginas iniciales
            for (let i = 1; i <= Math.min(2, totalPaginas); i++) {
                html += `
                    <button onclick="cambiarPagina(\${i})" class="flex items-center justify-center px-4 h-10 text-lg rounded-lg \${i === paginaActual ? "bg-[#37c8b2] text-white" : "text-[#37c8b2] border-2 border-[#37c8b2] hover:bg-[#98dbe3] hover:text-white"} transition-colors">
                        \${i}
                    </button>
                `;
            }
            
            // Separador si hay muchas páginas
            if (paginaActual > 4) {
                html += `
                    <span class="flex items-center justify-center px-4 h-10 text-lg text-[#37c8b2]">...</span>
                `;
            }
            
            // Páginas alrededor de la actual
            const inicio = Math.max(3, paginaActual - 1);
            const fin = Math.min(totalPaginas - 2, paginaActual + 1);
            
            for (let i = inicio; i <= fin; i++) {
                if (i > 2 && i < totalPaginas - 1) {
                    html += `
                        <button onclick="cambiarPagina(\${i})" class="flex items-center justify-center px-4 h-10 text-lg rounded-lg \${i === paginaActual ? "bg-[#37c8b2] text-white" : "text-[#37c8b2] border-2 border-[#37c8b2] hover:bg-[#98dbe3] hover:text-white"} transition-colors">
                            \${i}
                        </button>
                    `;
                }
            }
            
            // Separador si hay muchas páginas
            if (paginaActual < totalPaginas - 3) {
                html += `
                    <span class="flex items-center justify-center px-4 h-10 text-lg text-[#37c8b2]">...</span>
                `;
            }
            
            // Páginas finales
            if (totalPaginas > 2) {
                for (let i = Math.max(totalPaginas - 1, 3); i <= totalPaginas; i++) {
                    html += `
                        <button onclick="cambiarPagina(\${i})" class="flex items-center justify-center px-4 h-10 text-lg rounded-lg \${i === paginaActual ? "bg-[#37c8b2] text-white" : "text-[#37c8b2] border-2 border-[#37c8b2] hover:bg-[#98dbe3] hover:text-white"} transition-colors">
                            \${i}
                        </button>
                    `;
                }
            }
            
            // Botón Siguiente
            if (paginaActual < totalPaginas) {
                html += `
                    <button onclick="cambiarPagina(\${paginaActual + 1})" class="flex items-center justify-center px-4 h-10 text-lg rounded-lg text-[#37c8b2] border-2 border-[#37c8b2] hover:bg-[#98dbe3] hover:text-white transition-colors">
                        <i class="fas fa-angle-right"></i>
                    </button>
                `;
            }
            
            // Botón Última página
            if (totalPaginas > 10 && paginaActual < totalPaginas) {
                html += `
                    <button onclick="cambiarPagina(\${totalPaginas})" class="flex items-center justify-center px-4 h-10 text-lg rounded-lg text-[#37c8b2] border-2 border-[#37c8b2] hover:bg-[#98dbe3] hover:text-white transition-colors">
                        <i class="fas fa-angle-double-right"></i>
                    </button>
                `;
            }
            
            paginacion.innerHTML = html;
        }
        
        // Cambiar de página
        function cambiarPagina(pagina) {
            paginaActual = pagina;
            actualizarURL();
            actualizarResultados();
            actualizarPaginacion();
            window.scrollTo({top: 0, behavior: "smooth"});
        }
        
        // Mostrar detalles de la propiedad en modal
        function mostrarDetalles(id) {
            const propiedad = propiedadesData.find(p => p.id === id);
            if (!propiedad) return;
            
            // Configurar datos en el modal
            document.getElementById("modalNombre").textContent = propiedad.nombre;
            document.getElementById("modalPrecio").textContent = `Precio: \${propiedad.precio_formateado}`;
            document.getElementById("modalUbicacion").textContent = `Ubicación: \${propiedad.distrito}`;
            document.getElementById("modalArea").textContent = `Área: \${propiedad.area_formateada}`;
            document.getElementById("modalNivel").textContent = `Pisos: \${propiedad.nivel}`;
            
            // Configurar ambientes
            const ambientesContainer = document.getElementById("modalAmbientes");
            ambientesContainer.innerHTML = "";
            
            try {
                const ambientes = JSON.parse(propiedad.ambiente);
                for (const [piso, items] of Object.entries(ambientes)) {
                    const pisoContainer = document.createElement("div");
                    pisoContainer.className = "mb-4";
                    
                    const h3 = document.createElement("h3");
                    h3.className = "text-black font-semibold text-lg mb-2";
                    h3.textContent = `\${piso}:`;
                    pisoContainer.appendChild(h3);
                    
                    const ul = document.createElement("ul");
                    ul.className = "list-disc pl-8 space-y-1";
                    
                    items.forEach(item => {
                        const li = document.createElement("li");
                        li.className = "text-black";
                        li.textContent = item;
                        ul.appendChild(li);
                    });
                    
                    pisoContainer.appendChild(ul);
                    ambientesContainer.appendChild(pisoContainer);
                }
            } catch (e) {
                console.error("Error al parsear ambientes:", e);
                ambientesContainer.innerHTML = "<p>Información de ambientes no disponible</p>";
            }
            
            // Configurar carrusel de imágenes
            const modalImage = document.getElementById("modalImage");
            let currentImageIndex = 0;

            if (propiedad.otras_imagenes.length > 0) {
                modalImage.src = propiedad.otras_imagenes[currentImageIndex];
                
                document.getElementById("prevImage").onclick = () => {
                    currentImageIndex = (currentImageIndex - 1 + propiedad.otras_imagenes.length) % propiedad.otras_imagenes.length;
                    modalImage.src = propiedad.otras_imagenes[currentImageIndex];
                };
                
                document.getElementById("nextImage").onclick = () => {
                    currentImageIndex = (currentImageIndex + 1) % propiedad.otras_imagenes.length;
                    modalImage.src = propiedad.otras_imagenes[currentImageIndex];
                };
            } else {
                modalImage.src = "/TF/assets/img/imagenotfound.webp";
            }
            
            // Mostrar modal
            document.getElementById("modalDetalles").classList.remove("hidden");
        }
        
        // Resetear filtros
        function resetFiltros() {
            document.getElementById("tipoInmueble").value = "";
            document.getElementById("tipoOperacion").value = "";
            document.getElementById("distrito").value = "";
            
            // Limpiar URL
            window.history.pushState({}, "", window.location.pathname);
            
            // Mostrar carrusel y ocultar resultados
            const carrusel = document.getElementById("carruselPropiedades");
            const resultados = document.getElementById("propiedadesFiltradas");
            
            carrusel.classList.remove("hidden");
            resultados.classList.add("hidden");
            
            document.getElementById("tituloResultados").textContent = "Nuestras propiedades";
            document.getElementById("subtituloResultados").textContent = "Encuentra la propiedad de tus sueños";
        }
        
        // Inicializar cuando el DOM esté listo
        document.addEventListener("DOMContentLoaded", function() {
            inicializarSelects();
            
            // Manejar envío del formulario
            document.getElementById("filtroForm").addEventListener("submit", function(e) {
                e.preventDefault();
                filtrarPropiedades();
            });
            
            // Cerrar modal
            document.getElementById("closeModal").addEventListener("click", function() {
                document.getElementById("modalDetalles").classList.add("hidden");
            });
            
            // Cerrar modal al hacer clic fuera
            document.getElementById("modalDetalles").addEventListener("click", function(e) {
                if (e.target === this) {
                    this.classList.add("hidden");
                }
            });
            
            // Manejar parámetros de URL al cargar
            const urlParams = new URLSearchParams(window.location.search);
            if (urlParams.has("tipo_inmueble") || urlParams.has("operacion") || urlParams.has("distrito")) {
                if (urlParams.has("tipo_inmueble")) {
                    document.getElementById("tipoInmueble").value = urlParams.get("tipo_inmueble");
                    actualizarOperaciones();
                }
                if (urlParams.has("operacion")) {
                    document.getElementById("tipoOperacion").value = urlParams.get("operacion");
                    actualizarDistritos();
                }
                if (urlParams.has("distrito")) {
                    document.getElementById("distrito").value = urlParams.get("distrito");
                }
                if (urlParams.has("pagina")) {
                    paginaActual = parseInt(urlParams.get("pagina")) || 1;
                }
                
                filtrarPropiedades();
            }
        });
    </script>
</body>
</html>
HTML;

    return $html;
}

// Ejecutar automáticamente la generación
$response = generatePropertyPage($conn);
echo json_encode($response);
?>