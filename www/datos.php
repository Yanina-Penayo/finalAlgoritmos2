<?php
require_once __DIR__ . '/../models/funciones.php';

try {
    $pdo = getConnection();

    $archivo = __DIR__ . '/datos.dat';
    if (!file_exists($archivo)) {
        die("No se encontró el archivo datos.dat\n");
    }

    $handle = fopen($archivo, 'r');
    if (!$handle) {
        die("No se pudo abrir el archivo datos.dat\n");
    }

    $insertados = 0;
    $lineaNro = 0;

    while (($linea = fgets($handle)) !== false) {
        $lineaNro++;
        $linea = trim($linea);

        if (empty($linea)) continue;

        $datos = explode('|', $linea);

        // Asegurarse que haya exactamente 4 columnas (sin id_dato)
        if (count($datos) !== 4 ) {
            echo "Línea inválida ($lineaNro): $linea\n";
            continue;
        }

        list($telefono, $email, $web, $id_agente_cultural) = $datos;

        // Validar datos esenciales
        if (empty($telefono) && empty($email) && empty($web)) {
            echo "Línea vacía de datos ($lineaNro): $linea\n";
            continue;
        }

        $stmt = $pdo->prepare("
            INSERT INTO datos (telefono, email, web, id_agente_cultural)
            VALUES (:telefono, :email, :web, :id_agente_cultural)
        ");

        $stmt->execute([
            ':telefono' => $telefono ?: null,
            ':email' => $email ?: null,
            ':web' => $web ?: null,
            ':id_agente_cultural' => $id_agente_cultural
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
