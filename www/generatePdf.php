<?php
session_start();
require __DIR__ . '/../vendor/setasign/fpdf/fpdf.php';
require_once __DIR__ . '/../models/funciones.php'; 

$id = $_GET['id'] ?? '';
if (!$id) {
    die('Falta el parámetro id.');
}

// Variables de entorno para conexión MySQL
$dbHost = getenv('DB_HOST');
$dbPort = getenv('DB_PORT') ?: 3306;
$dbName = getenv('DB_NAME');
$dbUser = getenv('DB_USER');
$dbPassword = getenv('DB_PASSWORD');

try {
    $pdo= getConnection();
} catch (PDOException $e) {
    die("Error al conectar con la base de datos: " . $e->getMessage());
}
$radio = obtenerDatosRadio($pdo, (int)$id);
if (!$radio) {
    die('No se encontraron datos para este id.');
}

$pdf = new FPDF();
$pdf->AddPage();

$pdf->SetFont('Arial', 'B', 20);
$pdf->SetTextColor(33, 37, 41);
$pdf->Cell(0, 15, mb_convert_encoding('Resultado de busqueda de Radios', 'ISO-8859-1', 'UTF-8'), 0, 1, 'C');

$pdf->Ln(8);

$headerFillColor = [220, 230, 241]; 
$borderColor = [222, 226, 230];
$textColor = [33, 37, 41];
$rowFillColor = [248, 249, 250];

$pdf->SetFont('Arial', 'B', 14);
$pdf->SetFillColor(...$headerFillColor);
$pdf->SetDrawColor(...$borderColor);
$pdf->SetTextColor(...$textColor);
$pdf->SetLineWidth(0.4);
$pdf->Cell(0, 10, mb_convert_encoding('Información solicitada', 'ISO-8859-1', 'UTF-8'), 1, 1, 'C');

$pdf->SetFont('Arial', '', 12);
$fill = false;

$campos = [
    'Nombre' => $radio['detail'] ?? '',
    'Provincia' => $radio['provincia'] ?? '',
    'Localidad' => $radio['localidad'] ?? '',
    'Subcategoria' => $radio['subcategoria'] ?? '',
    'Fuente' => $radio['fuente'] ?? '',
    'Señal' => $radio['detail'] ?? '',
    'Frecuencia' => $radio['frecuencia'] ?? '',
    'Calle' => $radio['calle'] ?? '',
    'Telefono' => $radio['telefono'] ?? '',
    'Email' => $radio['email'] ?? '',
    'Web' => $radio['web'] ?? '',
    'Latitud' => $radio['latitud'] ?? '',
    'Longitud' => $radio['longitud'] ?? ''
];

foreach ($campos as $label => $valor) {
    if ($fill) {
        $pdf->SetFillColor($rowFillColor[0], $rowFillColor[1], $rowFillColor[2]);
    } else {
        $pdf->SetFillColor(255, 255, 255);
    }
    $pdf->Cell(50, 10, mb_convert_encoding($label, 'ISO-8859-1', 'UTF-8'), 1, 0, 'L', true);
    $pdf->Cell(0, 10, mb_convert_encoding($valor, 'ISO-8859-1', 'UTF-8'), 1, 1, 'L', true);
    $fill = !$fill;
}


$pdf->Ln(5);
$pdf->SetFont('Arial', 'I', 9);
$pdf->SetTextColor(150, 150, 150);
$pdf->Cell(0, 6, 'Fecha y hora: ' . date('d/m/Y H:i:s'), 0, 1, 'C');
$pdf->Cell(0, 6, 'ID consultado: ' . $id, 0, 1, 'C');

$pdf->Output('reporte_radio.pdf', 'D');
exit;
