<?php
require_once __DIR__ . '/../dashboardadmin/conexion.php';
require_once 'C:/xampp/htdocs/TF/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;

try {
    // Verificar la conexión
    if (!isset($conn)) {
        throw new Exception("No hay conexión a la base de datos");
    }

    // Crear nuevo documento Excel
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Estilo para encabezados
    $headerStyle = [
        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
        'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '4472C4']],
        'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
    ];
    
    // Encabezados
    $headers = ['Nombre de Cliente','Apellido de Cliente', 'DNI', 'Teléfono', 'Correo','Tipo de Consulta','Mensaje', 'Nombre del Asesor', 'Cargo', 'Fecha de Consulta'];
    $sheet->fromArray($headers, null, 'A1');
    $sheet->getStyle('A1:J1')->applyFromArray($headerStyle);
    
    // Consulta SQL
    $sql = "SELECT cl.nombre AS nombre_cliente, cl.apellido, cl.dni, cl.telefono, cl.correo, cl.tipo_consulta, 
                cl.mensaje, a.nombre AS nombre_asesor, a.cargo, c.fecha 
            FROM contactos c
            JOIN asesor a ON c.asesor_id = a.asesor_id
            JOIN clientes cl ON c.cliente_id = cl.cliente_id";
    
    $stmt = $conn->query($sql);
    
    if ($stmt->rowCount() > 0) {
        $rowIndex = 2;
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $sheet->fromArray($row, null, 'A' . $rowIndex);
            $rowIndex++;
        }
        
        // Autoajustar columnas
        foreach (range('A', 'J') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Estilo para celdas de datos
        $dataStyle = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT]
        ];
        $sheet->getStyle('A2:J' . ($rowIndex-1))->applyFromArray($dataStyle);
        
        // Formato de fecha
        $sheet->getStyle('J2:J' . ($rowIndex-1))
              ->getNumberFormat()
              ->setFormatCode('yyyy-mm-dd hh:mm:ss');
    } else {
        $sheet->setCellValue('A2', 'No hay datos disponibles')->mergeCells('A2:J2');
    }
    
    // Configurar descarga
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment;filename="reporte_contactos.xlsx"');
    header('Cache-Control: max-age=0');
    
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
    
} catch (Exception $e) {
    die("Error al generar el reporte: " . $e->getMessage());
}