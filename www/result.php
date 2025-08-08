<?php
require_once __DIR__ . '/../models/funciones.php'; // Asumo que aquí está la función getConnection()
session_start();

$id = $_GET['id'] ?? '';

if (!$id) {
    die('Missing id parameter.');
}
try {
    $pdo = getConnection();
    $radio = obtenerDatosRadio($pdo, $id);

    if (!$radio) {
        die("No se encontró la radio solicitada.");
    }
} catch (PDOException $e) {
    die("Error de base de datos: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8" />
    <title>Detalle Radio <?= htmlspecialchars($radio['nombre'] ?? '') ?></title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" rel="stylesheet" />
    <style>
        #map {
            height: 400px;
            width: 100%;
            border: 1px solid #ccc;
            margin-top: 20px;
            border-radius: 8px;
        }
    </style>
</head>
<body>
<div class="container my-4">
    <h2 class="text-primary mb-4">Detalle de Radio</h2>

    <div class="row mb-3">
        <div class="col-md-6">
            <p><strong>Nombre:</strong> <?= htmlspecialchars($radio['detail']) ?></p>
            <p><strong>Provincia:</strong> <?= htmlspecialchars($radio['provincia']) ?></p>
            <p><strong>Localidad:</strong> <?= htmlspecialchars($radio['localidad']) ?></p>
            <p><strong>Subcategoría:</strong> <?= htmlspecialchars($radio['subcategoria']) ?></p>
            <p><strong>Fuente:</strong> <?= htmlspecialchars($radio['fuente']) ?></p>
            <p><strong>Señal:</strong> <?= htmlspecialchars($radio['detail']) ?></p>
            <p><strong>Frecuencia:</strong> <?= htmlspecialchars($radio['frecuencia']) ?></p>
        </div>
        <div class="col-md-6">
            <p><strong>Dirección:</strong> <?= htmlspecialchars($radio['calle']) ?></p>
            <p><strong>Teléfono:</strong> <?= htmlspecialchars($radio['telefono']) ?></p>
            <p><strong>Email:</strong> <?= htmlspecialchars($radio['email']) ?></p>
            <p><strong>Web:</strong> <a href="<?= htmlspecialchars($radio['web']) ?>" target="_blank"><?= htmlspecialchars($radio['web']) ?></a></p>
            <p><strong>Latitud:</strong> <?= htmlspecialchars($radio['latitud']) ?></p>
            <p><strong>Longitud:</strong> <?= htmlspecialchars($radio['longitud']) ?></p>
        </div>
    </div>

    <div id="map"></div>
</div>
<div class="d-flex gap-2 justify-content-end mt-3 mb-4 me-4">
    <form method="GET" action="generatePdf.php?id=<?= urlencode($radio['id_agente_cultural']) ?>">
        <input type="hidden" name="id" value="<?= htmlspecialchars($radio['id_agente_cultural'] ?? '') ?>">
        <input type="hidden" name="action" value="download">
        <button type="submit" class="btn btn-success">
            📄 Descargar PDF
        </button>
    </form>
</div>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
    const lat = <?= json_encode(floatval($radio['latitud'] ?? 0)) ?>;
    const lon = <?= json_encode(floatval($radio['longitud'] ?? 0)) ?>;
    const name = <?= json_encode($radio['nombre'] ?? '') ?>;

    const map = L.map('map').setView([lat, lon], 13);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);
    L.marker([lat, lon]).addTo(map).bindPopup(name).openPopup();
</script>
</body>
</html>
