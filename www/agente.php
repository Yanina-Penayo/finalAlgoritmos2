<?php
// Conexión PDO a MySQL (ajustar datos)
$host = 'mysql';
$db   = 'radio_final';
$user = 'root';
$pass = 'root123';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];
$filePath = __DIR__ . '/domicilios.dat';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Cargar localidades válidas para validar FK
    $stmtLoc = $pdo->query("SELECT id_localidad FROM localidades");
    $localidadesValidas = [];
    while ($row = $stmtLoc->fetch(PDO::FETCH_ASSOC)) {
        $localidadesValidas[$row['id_localidad']] = true;
    }

} catch (PDOException $e) {
    die("Error de conexión: " . $e->getMessage());
}

// Ruta archivo
$filePath = __DIR__ . '/domicilios.dat';

if (!file_exists($filePath)) {
    die("No se encontró el archivo: $filePath\n");
}

$handle = fopen($filePath, 'r');
if (!$handle) {
    die("No se pudo abrir el archivo: $filePath\n");
}

$lineNum = 0;
$insertCount = 0;

while (($line = fgets($handle)) !== false) {
    $lineNum++;
    $fields = explode('|', trim($line));

    if (count($fields) < 7) {
        echo "Línea inválida ($lineNum): menos de 7 campos.\n";
        continue;
    }

    // Campos
    $id_agente_cultural = trim($fields[0]);
    $calle = trim($fields[1]);
    $piso = trim($fields[2]);
    $codigo_postal = trim($fields[3]);
    $id_localidad = trim($fields[4]);
    $latitud = trim($fields[5]);
    $longitud = trim($fields[6]);

    // Validaciones
    if ($id_agente_cultural === '' || $calle === '' || $id_localidad === '') {
        echo "Línea inválida ($lineNum): campos obligatorios vacíos (id_agente_cultural, calle o id_localidad).\n";
        continue;
    }

    if (!ctype_digit($id_localidad)) {
        echo "Línea inválida ($lineNum): id_localidad no es numérico.\n";
        continue;
    }

    if (!isset($localidadesValidas[$id_localidad])) {
        echo "Línea inválida ($lineNum): id_localidad no existe en tabla localidades.\n";
        continue;
    }

    // Insertar registro
    try {
        $sql = "INSERT INTO domicilios 
            (calle, piso, codigo_postal, id_localidad, id_agente_cultural, latitud, longitud) 
            VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$calle, $piso, $codigo_postal, $id_localidad, $id_agente_cultural, $latitud ?: null, $longitud ?: null]);
        $insertCount++;
    } catch (PDOException $e) {
        echo "Error de base de datos en línea $lineNum: " . $e->getMessage() . "\n";
        continue;
    }
}

fclose($handle);

echo "Proceso completado. Total de registros insertados: $insertCount\n";