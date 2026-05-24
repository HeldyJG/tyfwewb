<?php
// Procesar las operaciones de la base de datos
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = isset($_POST['action']) ? $_POST['action'] : '';

    try {
        // Operaciones para proyectos
        if ($action === 'guardar_proyecto') {
            $conn->beginTransaction(); 

            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            $nombre = isset($_POST['nombre']) ? sanitize($_POST['nombre']) : '';
            $url = isset($_POST['url']) ? sanitize($_POST['url']) : '';
            $imagen = isset($_POST['imagen']) ? sanitize($_POST['imagen']) : '';
            $imagen_eliminada = isset($_POST['imagen_eliminada']) ? (int)$_POST['imagen_eliminada'] : 0;

            if (empty($nombre)) throw new Exception("El nombre del proyecto es obligatorio.");
            if (!empty($url) && (strpos($url, 'http://') === 0 || strpos($url, 'https://') === 0)) {
                throw new Exception("La URL debe ser una ruta relativa (ej: proyecto/t_propio.html)");
            }

            // Manejar imagen
            if (!empty($_FILES['imagen_upload']['name'])) {
                $uploadedImage = handleSingleImageUploadHierarchical($_FILES['imagen_upload'], 'proyecto', $nombre);
                if ($uploadedImage) {
                    if (!empty($imagen)) deleteImageFile($imagen);
                    $imagen = $uploadedImage;
                }
            }
            // Eliminar imagen si se indica
            if ($imagen_eliminada == 1) {
                if (!empty($imagen)) deleteImageFile($imagen);
                $imagen = '';
            }

            // Guardar en BD
            $sql = $id > 0 
                ? "UPDATE proyecto SET nombre = :nombre, url = :url, imagen = :imagen WHERE id = :id" 
                : "INSERT INTO proyecto (nombre, url, imagen) VALUES (:nombre, :url, :imagen)";
            
            $stmt = $conn->prepare($sql);
            if ($id > 0) $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->bindParam(':nombre', $nombre, PDO::PARAM_STR);
            $stmt->bindParam(':url', $url, PDO::PARAM_STR);
            $stmt->bindParam(':imagen', $imagen, PDO::PARAM_STR);
            $stmt->execute();

                // Manejar imágenes eliminadas
                if (isset($_POST['imagenes_eliminadas']) && !empty($_POST['imagenes_eliminadas'])) {
                    $imagenesEliminadas = json_decode($_POST['imagenes_eliminadas'], true);
                    if (is_array($imagenesEliminadas) && !empty($imagenesEliminadas)) {
                        $selectStmt = $conn->prepare("SELECT imagen FROM proyecto WHERE id = :id");

                        foreach ($imagenesEliminadas as $imagenId) {
                            $selectStmt->bindParam(':imagen_id', $imagenId, PDO::PARAM_INT);
                            $selectStmt->bindParam(':proyecto_id', $categoria_id, PDO::PARAM_INT);
                            $selectStmt->execute();
                            deleteImageFile($selectStmt->fetchColumn());
                            
                            $deleteStmt->bindParam(':imagen_id', $imagenId, PDO::PARAM_INT);
                            $deleteStmt->bindParam(':proyecto:id', $categoria_id, PDO::PARAM_INT);
                            $deleteStmt->execute();
                        }
                    }
                }

                $conn->commit();
            header('Location: ' . $_SERVER['PHP_SELF'] . '?section=proyectos&status=success');
            exit();

        } elseif ($action === 'borrar_proyecto') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id <= 0) exit();

    $conn->beginTransaction();
    try {
        // PRIMERO: Obtener la ruta de la imagen
        $sql = "SELECT imagen FROM proyecto WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $imagePath = $stmt->fetchColumn();
        
        // SEGUNDO: Eliminar el registro de la base de datos
        $sql = "DELETE FROM proyecto WHERE id = :id";
        $stmt = $conn->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        // TERCERO: Eliminar el archivo físico si existe
        if (!empty($imagePath) && file_exists($imagePath)) {
            unlink($imagePath);
            error_log("Imagen de proyecto eliminada: $imagePath");
        } else if (!empty($imagePath)) {
            // Intentar con ruta absoluta
            $absolutePath = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($imagePath, '/');
            if (file_exists($absolutePath)) {
                unlink($absolutePath);
                error_log("Imagen de proyecto eliminada (ruta absoluta): $absolutePath");
            } else {
                error_log("No se pudo encontrar la imagen para eliminar: $imagePath");
            }
        }
        
        $conn->commit();
        header('Location: ' . $_SERVER['PHP_SELF'] . '?section=proyectos&status=deleted');
        exit();
    } catch (Exception $e) {
        $conn->rollBack();
        error_log("Error al borrar proyecto: " . $e->getMessage());
        throw $e;
    }

        // Operaciones para categorías
        } elseif ($action === 'guardar_categoria') {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            $nombre = isset($_POST['nombre']) ? sanitize($_POST['nombre']) : '';
            $proyecto_id = isset($_POST['proyecto_id']) ? (int)$_POST['proyecto_id'] : 0;

            if (empty($nombre) || empty($proyecto_id)) {
                throw new Exception("El nombre y el ID del proyecto son obligatorios.");
            }

            $conn->beginTransaction();
            try {
                // Guardar categoría
                $sql = $id > 0 
                    ? "UPDATE categoria_proyecto SET nombre = :nombre, proyecto_id = :proyecto_id WHERE id = :id" 
                    : "INSERT INTO categoria_proyecto (nombre, proyecto_id) VALUES (:nombre, :proyecto_id)";
                
                $stmt = $conn->prepare($sql);
                if ($id > 0) $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->bindParam(':nombre', $nombre, PDO::PARAM_STR);
                $stmt->bindParam(':proyecto_id', $proyecto_id, PDO::PARAM_INT);
                $stmt->execute();
                $categoria_id = $id > 0 ? $id : $conn->lastInsertId();

                // Manejar imágenes eliminadas 
                if (isset($_POST['imagenes_eliminadas']) && !empty($_POST['imagenes_eliminadas'])) {
                    $imagenesEliminadas = json_decode($_POST['imagenes_eliminadas'], true);
                    if (is_array($imagenesEliminadas) && !empty($imagenesEliminadas)) {
                        $selectStmt = $conn->prepare(
                            "SELECT ruta_imagen FROM categoria_imagen WHERE id = :imagen_id AND categoria_id = :categoria_id"
                        );
                        $deleteStmt = $conn->prepare(
                            "DELETE FROM categoria_imagen WHERE id = :imagen_id AND categoria_id = :categoria_id"
                        );

                        foreach ($imagenesEliminadas as $imagenId) {
                            if (!is_numeric($imagenId)) continue;
                            
                            $imagenId = (int)$imagenId;
                            
                            // Obtener ruta de la imagen antes de eliminar de BD
                            $selectStmt->bindParam(':imagen_id', $imagenId, PDO::PARAM_INT);
                            $selectStmt->bindParam(':categoria_id', $categoria_id, PDO::PARAM_INT);
                            $selectStmt->execute();
                            $imagePath = $selectStmt->fetchColumn();
                            
                            // Eliminar de la base de datos
                            $deleteStmt->bindParam(':imagen_id', $imagenId, PDO::PARAM_INT);
                            $deleteStmt->bindParam(':categoria_id', $categoria_id, PDO::PARAM_INT);
                            $deleteStmt->execute();
                            
                            // Eliminar archivo físico
                            if ($imagePath) {
                                deleteImageFile($imagePath);
                                error_log("Imagen de categoría eliminada: $imagePath");
                            }
                        }
                    }
                }

                // Manejar imágenes nuevas
                if (!empty($_FILES['imagenes_upload']['name'][0])) {
                    $sqlProyecto = "SELECT nombre FROM proyecto WHERE id = :proyecto_id";
                    $stmtProyecto = $conn->prepare($sqlProyecto);
                    $stmtProyecto->bindParam(':proyecto_id', $proyecto_id, PDO::PARAM_INT);
                    $stmtProyecto->execute();
                    $uploadedImages = handleImageUploadsHierarchical($_FILES['imagenes_upload'], 'categoria_proyecto', $stmtProyecto->fetchColumn(), $nombre
                    );

                    $imgStmt = $conn->prepare(
                        "INSERT INTO categoria_imagen (categoria_id, ruta_imagen) VALUES (:categoria_id, :ruta_imagen)"
                    );
                    foreach ($uploadedImages as $imagePath) {
                        $imgStmt->bindParam(':categoria_id', $categoria_id, PDO::PARAM_INT);
                        $imgStmt->bindParam(':ruta_imagen', $imagePath, PDO::PARAM_STR);
                        $imgStmt->execute();
                    }
                }

                $conn->commit();
                header('Location: ' . $_SERVER['PHP_SELF'] . '?section=categorias&status=success');
                exit();
            } catch (Exception $e) {
                $conn->rollBack();
                throw $e;
            }

        } elseif ($action === 'borrar_categoria') {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            if ($id <= 0) exit();

            $conn->beginTransaction();
            try {
                // Eliminar imágenes asociadas
                $stmt = $conn->prepare("SELECT ruta_imagen FROM categoria_imagen WHERE categoria_id = :id");
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->execute();
                foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $imagePath) {
                    deleteImageFile($imagePath);
                }

                $stmt = $conn->prepare("DELETE FROM categoria_imagen WHERE categoria_id = :id");
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->execute();

                // Eliminar categoría
                $stmt = $conn->prepare("DELETE FROM categoria_proyecto WHERE id = :id");
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->execute();

                $conn->commit();
                header('Location: ' . $_SERVER['PHP_SELF'] . '?section=categorias&status=deleted');
                exit();
            } catch (Exception $e) {
                $conn->rollBack();
                throw $e;
            }

        // Operaciones para propiedades
        } elseif ($action === 'guardar_propiedad') {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            $nombre = isset($_POST['nombre']) ? sanitize($_POST['nombre']) : '';
            $ubicacion = isset($_POST['ubicacion']) ? sanitize($_POST['ubicacion']) : '';
            $precio = isset($_POST['precio']) ? (float)$_POST['precio'] : 0;
            $tipo_inmueble = isset($_POST['tipo_inmueble']) ? sanitize($_POST['tipo_inmueble']) : '';
            $area_terreno = isset($_POST['area_terreno']) ? sanitize($_POST['area_terreno']) : '';
            $nivel = isset($_POST['nivel']) && $_POST['nivel'] !== '' ? (int)$_POST['nivel'] : null;
            $tipo_operacion = isset($_POST['tipo_operacion']) ? sanitize($_POST['tipo_operacion']) : 'Venta';
            $ambiente = isset($_POST['ambiente']) ? $_POST['ambiente'] : '{}';
            $moneda = isset($_POST['moneda']) ? sanitize($_POST['moneda']) : 'PEN';
            $imagenesEliminar = isset($_POST['imagen_eliminar']) ? $_POST['imagen_eliminar'] : [];

            if (empty($nombre) || empty($ubicacion) || empty($tipo_inmueble)) {
                throw new Exception("Nombre, ubicación y tipo de inmueble son obligatorios.");
            }

            $conn->beginTransaction();
            try {
                // Procesar ambiente
                if (!empty($ambiente)) {
                    try {
                        $ambienteObj = json_decode($ambiente, true);
                        if (json_last_error() !== JSON_ERROR_NONE) {
                            $ambienteObj = [];
                            foreach (explode(';', $ambiente) as $part) {
                                $part = trim($part);
                                if (strpos($part, ':') !== false) {
                                    list($floor, $rooms) = explode(':', $part, 2);
                                    $ambienteObj[trim($floor)] = array_map('trim', explode(',', $rooms));
                                }
                            }
                            $ambiente = json_encode($ambienteObj);
                        }
                    } catch (Exception $e) {
                        $ambiente = '{}';
                    }
                } else {
                    $ambiente = '{}';
                }

                // Guardar propiedad
                $sql = $id > 0 
                    ? "UPDATE propiedades SET nombre=:nombre, ubicacion=:ubicacion, precio=:precio, tipo_inmueble=:tipo_inmueble, area_terreno=:area_terreno, nivel=:nivel, tipo_operacion=:tipo_operacion, ambiente=:ambiente, moneda=:moneda WHERE id=:id"
                    : "INSERT INTO propiedades (nombre, ubicacion, precio, tipo_inmueble, area_terreno, nivel, tipo_operacion, ambiente, moneda) VALUES (:nombre, :ubicacion, :precio, :tipo_inmueble, :area_terreno, :nivel, :tipo_operacion, :ambiente, :moneda)";
                
                $stmt = $conn->prepare($sql);
                if ($id > 0) $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->bindParam(':nombre', $nombre, PDO::PARAM_STR);
                $stmt->bindParam(':ubicacion', $ubicacion, PDO::PARAM_STR);
                $stmt->bindParam(':precio', $precio);
                $stmt->bindParam(':tipo_inmueble', $tipo_inmueble, PDO::PARAM_STR);
                $stmt->bindParam(':area_terreno', $area_terreno, PDO::PARAM_STR);
                $stmt->bindParam(':nivel', $nivel, PDO::PARAM_INT);
                $stmt->bindParam(':tipo_operacion', $tipo_operacion, PDO::PARAM_STR);
                $stmt->bindParam(':ambiente', $ambiente, PDO::PARAM_STR);
                $stmt->bindParam(':moneda', $moneda, PDO::PARAM_STR);
                $stmt->execute();
                $propiedad_id = $id > 0 ? $id : $conn->lastInsertId();

        // Manejar imágenes eliminadas PRIMERO
        if (!empty($imagenesEliminar)) {
            $selectStmt = $conn->prepare("SELECT ruta_imagen FROM propiedad_imagen WHERE id=:imagen_id AND propiedad_id=:propiedad_id");
            $deleteStmt = $conn->prepare("DELETE FROM propiedad_imagen WHERE id=:imagen_id AND propiedad_id=:propiedad_id");
            
            foreach ($imagenesEliminar as $imagenId) {
                if (!is_numeric($imagenId)) continue;
                
                $imagenId = (int)$imagenId;
                
                // Obtener ruta de la imagen antes de eliminar de BD
                $selectStmt->bindParam(':imagen_id', $imagenId, PDO::PARAM_INT);
                $selectStmt->bindParam(':propiedad_id', $propiedad_id, PDO::PARAM_INT);
                $selectStmt->execute();
                $imagePath = $selectStmt->fetchColumn();
                
                // Eliminar de la base de datos
                $deleteStmt->bindParam(':imagen_id', $imagenId, PDO::PARAM_INT);
                $deleteStmt->bindParam(':propiedad_id', $propiedad_id, PDO::PARAM_INT);
                $deleteStmt->execute();
                
                // Eliminar archivo físico
                if ($imagePath) {
                    deleteImageFile($imagePath);
                    error_log("Imagen de propiedad eliminada: $imagePath");
                }
            }
        }

        // Manejar imágenes nuevas
        if (!empty($_FILES['imagenes_upload']['name'][0])) {
            $uploadedImages = handleImageUploadsHierarchical($_FILES['imagenes_upload'], 'propiedades', null, null, $tipo_inmueble, $nombre);
            $imgStmt = $conn->prepare("INSERT INTO propiedad_imagen (propiedad_id, ruta_imagen) VALUES (:propiedad_id, :ruta_imagen)");
            
            foreach ($uploadedImages as $imagePath) {
                $imgStmt->bindParam(':propiedad_id', $propiedad_id, PDO::PARAM_INT);
                $imgStmt->bindParam(':ruta_imagen', $imagePath, PDO::PARAM_STR);
                $imgStmt->execute();
            }
        }

                $conn->commit();
                header('Location: ' . $_SERVER['PHP_SELF'] . '?section=propiedades&status=success');
                exit();
            } catch (Exception $e) {
                $conn->rollBack();
                throw $e;
            }

        } elseif ($action === 'borrar_propiedad') {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            if ($id <= 0) exit();

            $conn->beginTransaction();
            try {
                // Eliminar imágenes
                $stmt = $conn->prepare("SELECT ruta_imagen FROM propiedad_imagen WHERE propiedad_id = :id");
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->execute();
                foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $imagePath) {
                    deleteImageFile($imagePath);
                }

                $stmt = $conn->prepare("DELETE FROM propiedad_imagen WHERE propiedad_id = :id");
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->execute();

                // Eliminar propiedad
                $stmt = $conn->prepare("DELETE FROM propiedades WHERE id = :id");
                $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->execute();

                $conn->commit();
                header('Location: ' . $_SERVER['PHP_SELF'] . '?section=propiedades&status=deleted');
                exit();
            } catch (Exception $e) {
                $conn->rollBack();
                throw $e;
            }

        // Operaciones para asesores
        } elseif ($action === 'guardar_asesor') {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            $nombre = isset($_POST['nombre']) ? sanitize($_POST['nombre']) : '';
            $cargo = isset($_POST['cargo']) ? sanitize($_POST['cargo']) : '';
            $telefono = isset($_POST['telefono']) ? sanitize($_POST['telefono']) : '';
            $imagen_eliminada = isset($_POST['imagen_eliminada']) ? (int)$_POST['imagen_eliminada'] : 0;
            $imagen_actual = isset($_POST['imagen']) ? sanitize($_POST['imagen']) : '';

            if (empty($nombre) || empty($cargo) || empty($telefono)) {
                throw new Exception("Todos los campos son obligatorios.");
            }

            $conn->beginTransaction();
            try {
                $imagen = $imagen_actual;

                // Manejar imagen
                if (!empty($_FILES['imagen_upload']['name'])) {
                    $uploadedImage = handleSingleImageUploadHierarchical($_FILES['imagen_upload'], 'asesor');
                    if ($uploadedImage) {
                        if (!empty($imagen_actual)) deleteImageFile($imagen_actual);
                        $imagen = $uploadedImage;
                    } else {
                        throw new Exception("Error al subir la imagen.");
                    }
                } elseif ($imagen_eliminada == 1) {
                    deleteImageFile($imagen_actual);
                    $imagen = '';
                }

                if ($id === 0 && empty($imagen)) {
                    throw new Exception("Debe subir una imagen para el asesor.");
                }

                // Guardar asesor
                $sql = $id > 0 
                    ? "UPDATE asesor SET nombre=:nombre, cargo=:cargo, telefono=:telefono, imagen=:imagen WHERE asesor_id=:id" 
                    : "INSERT INTO asesor (nombre, cargo, telefono, imagen) VALUES (:nombre, :cargo, :telefono, :imagen)";
                
                $stmt = $conn->prepare($sql);
                if ($id > 0) $stmt->bindParam(':id', $id, PDO::PARAM_INT);
                $stmt->bindParam(':nombre', $nombre, PDO::PARAM_STR);
                $stmt->bindParam(':cargo', $cargo, PDO::PARAM_STR);
                $stmt->bindParam(':telefono', $telefono, PDO::PARAM_STR);
                $stmt->bindParam(':imagen', $imagen, PDO::PARAM_STR);
                $stmt->execute();

                $conn->commit();
                header('Location: ' . $_SERVER['PHP_SELF'] . '?section=asesores&status=success');
                exit();
            } catch (Exception $e) {
                $conn->rollBack();
                throw $e;
            }

        } elseif ($action === 'borrar_asesor') {
    $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
    if ($id <= 0) exit();

    $conn->beginTransaction();
    try {
        // obtener la ruta de la imagen
        $stmt = $conn->prepare("SELECT imagen FROM asesor WHERE asesor_id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $imagePath = $stmt->fetchColumn();
        
        // eliminar el registro de la base de datos
        $stmt = $conn->prepare("DELETE FROM asesor WHERE asesor_id = :id");
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        // eliminar el archivo físico si existe
        if (!empty($imagePath) && file_exists($imagePath)) {
            unlink($imagePath);
            error_log("Imagen de asesor eliminada: $imagePath");
        } else if (!empty($imagePath)) {
            // Intentar con ruta absoluta
            $absolutePath = $_SERVER['DOCUMENT_ROOT'] . '/' . ltrim($imagePath, '/');
            if (file_exists($absolutePath)) {
                unlink($absolutePath);
                error_log("Imagen de asesor eliminada (ruta absoluta): $absolutePath");
            } else {
                error_log("No se pudo encontrar la imagen para eliminar: $imagePath");
            }
        }
        
        $conn->commit();
        header('Location: ' . $_SERVER['PHP_SELF'] . '?section=asesores&status=deleted');
        exit();
    } catch (Exception $e) {
        $conn->rollBack();
        error_log("Error al borrar asesor: " . $e->getMessage());
        throw $e;
    }

        // Operaciones para clientes
        } elseif ($action === 'borrar_cliente') {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
            if ($id <= 0) exit();

            $stmt = $conn->prepare("DELETE FROM clientes WHERE cliente_id = :id");
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->execute();

            header('Location: ' . $_SERVER['PHP_SELF'] . '?section=clientes&status=deleted');
            exit();
        }
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}
