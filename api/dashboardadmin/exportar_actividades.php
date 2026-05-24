<?php
require_once __DIR__ . '/../../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

// Obtener datos del POST
$actividadesJson = $_POST['actividades'] ?? '[]';
$filename = $_POST['filename'] ?? 'reporte_actividades.xlsx';
$actividades = json_decode($actividadesJson, true);

// Validar datos
if (!is_array($actividades)) {
    die("Error: Datos de actividades no válidos");
}

// Crear nuevo documento Excel
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Historial de Actividades');

// Estilos para encabezados
$headerStyle = [
    'font' => [
        'bold' => true, 
        'color' => ['rgb' => 'FFFFFF'],
        'size' => 11
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID, 
        'startColor' => ['rgb' => '2E75B6']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => '000000']
        ]
    ]
];

// Estilo para celdas de datos
$dataStyle = [
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['rgb' => 'D9D9D9']
        ]
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_LEFT,
        'vertical' => Alignment::VERTICAL_TOP,
        'wrapText' => true
    ]
];

// Estilo para fechas
$dateStyle = [
    'numberFormat' => [
        'formatCode' => NumberFormat::FORMAT_DATE_DDMMYYYY
    ]
];

// Encabezados con ancho personalizado
$headers = [
    'ID' => 15,
    'Fecha' => 15,
    'Hora' => 12,
    'Tipo de Actividad' => 20,
    'Acción Realizada' => 25,
    'Usuario' => 20,
    'Elemento ID' => 15,
    'Sección' => 15,
    'Detalles' => 40
];

// Escribir encabezados
$col = 'A';
foreach ($headers as $header => $width) {
    $sheet->setCellValue($col.'1', $header);
    $sheet->getColumnDimension($col)->setWidth($width);
    $col++;
}

// Aplicar estilo a encabezados
$sheet->getStyle('A1:'.chr(65 + count($headers) - 1).'1')->applyFromArray($headerStyle);

// Encabezado primera fila
$sheet->freezePane('A2');

// Llenar datos
if (!empty($actividades)) {
    $row = 2;
    foreach ($actividades as $actividad) {
        try {
            $fechaHora = new DateTime($actividad['fecha']);
            $fecha = $fechaHora->format('Y-m-d');
            $hora = $fechaHora->format('H:i:s');
            
            // Procesar detalles
            $detalles = '';
            if (!empty($actividad['detalles'])) {
                if (is_string($actividad['detalles'])) {
                    // Intentar decodificar si es JSON
                    try {
                        $detallesArray = json_decode($actividad['detalles'], true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $detalles = implode("\n", array_map(
                                fn($k, $v) => "• $k: $v", 
                                array_keys($detallesArray), 
                                array_values($detallesArray)
                            ));
                        } else {
                            $detalles = $actividad['detalles'];
                        }
                    } catch (Exception $e) {
                        $detalles = $actividad['detalles'];
                    }
                } elseif (is_array($actividad['detalles'])) {
                    $detalles = implode("\n", array_map(
                        fn($k, $v) => "• $k: $v", 
                        array_keys($actividad['detalles']), 
                        array_values($actividad['detalles'])
                    ));
                }
            }

            $sheet->fromArray([
                $actividad['id'] ?? '',
                $fecha,
                $hora,
                $actividad['tipo'] ?? 'Desconocido',
                $actividad['accion'] ?? 'Acción no especificada',
                $actividad['usuario'] ?? 'Sistema',
                $actividad['elementoId'] ?? '',
                $actividad['seccion'] ?? '',
                $detalles
            ], null, "A{$row}");

            // Formato especial para columna de fecha
            $sheet->getStyle("B{$row}")->applyFromArray($dateStyle);
            
            $row++;
        } catch (Exception $e) {
            // Registrar error pero continuar con el siguiente registro
            error_log("Error procesando actividad: " . $e->getMessage());
            continue;
        }
    }

    // Aplicar estilo a datos
    $lastRow = $row - 1;
    $sheet->getStyle("A2:I{$lastRow}")->applyFromArray($dataStyle);

    // Autoajustar altura de filas para detalles
    for ($i = 2; $i <= $lastRow; $i++) {
        $sheet->getRowDimension($i)->setRowHeight(-1); // Autoajustar
    }
}

// Agregar filtros
$sheet->setAutoFilter("A1:I1");

// Agregar información del reporte
$sheet->setCellValue('K1', 'Reporte de Actividades');
$sheet->setCellValue('K2', 'Generado el:');
$sheet->setCellValue('L2', (new DateTime())->format('d/m/Y H:i:s'));
$sheet->setCellValue('K3', 'Total de registros:');
$sheet->setCellValue('L3', count($actividades));

// Estilo para información del reporte
$infoStyle = [
    'font' => ['bold' => true],
    'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT]
];
$sheet->getStyle('K1:L3')->applyFromArray($infoStyle);

// Configurar descarga
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;