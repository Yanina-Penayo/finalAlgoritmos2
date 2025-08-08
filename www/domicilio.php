<?php
require_once __DIR__ . '/../models/funciones.php';

try {
    $pdo = getConnection(); // Usa tu función de conexión a la base de datos

    $archivo = __DIR__ . '/domicilio.dat';
    if (!file_exists($archivo)) {
        die("No se encontró el archivo domicilio.dat\n");
    }

    $handle = fopen($archivo, 'r');
    if (!$handle) {
        die("No se pudo abrir el archivo domicilio.dat\n");
    }

    $insertados = 0;
    $lineaNro = 0;

    while (($linea = fgets($handle)) !== false) {
        $lineaNro++;
        $linea = trim($linea);

        $datos = explode('|', $linea);

        if (count($datos) !== 7) {
            echo "Línea inválida ($lineaNro): $linea\n";
            continue;
        }

        list($id_agente_cultural, $calle, $piso, $codigo_postal, $id_localidad, $latitud, $longitud) = $datos;

        // Validar datos mínimos necesarios
        if (empty($id_agente_cultural) || empty($calle) || empty($id_localidad)) {
            echo "Línea inválida ($lineaNro): $linea\n";
            continue;
        }

        // Insertar en la base
        $stmt = $pdo->prepare("
            INSERT INTO domicilios (calle, piso, codigo_postal, id_localidad, id_agente_cultural, latitud, longitud)
            VALUES (:calle, :piso, :codigo_postal, :id_localidad, :id_agente_cultural, :latitud, :longitud)
        ");

        $stmt->execute([
            ':calle' => $calle,
            ':piso' => $piso ?: null,
            ':codigo_postal' => $codigo_postal ?: null,
            ':id_localidad' => $id_localidad,
            ':id_agente_cultural' => $id_agente_cultural,
            ':latitud' => $latitud ?: null,
            ':longitud' => $longitud ?: null
        ]);

        $insertados++;
    }

    fclose($handle);
    echo "Proceso completado. Total de registros insertados: $insertados\n";

} catch (PDOException $e) {
    die("Error de base de datos: " . $e->getMessage() . "\n");
} catch (Exception $e) {
    die("Error: " . $e->getMessage() . "\n");
}
