<?php
session_start();
$apiBaseUrl = getenv('URL_API');
$apiUser = getenv('API_USER');
$apiPassword = getenv('API_PASSWORD');

$emailUsuario = isset($_SESSION['userEmail']) ? $_SESSION['userEmail'] : 'desconocido';

$province = trim($_GET['province'] ?? '');
$locality = trim($_GET['locality'] ?? '');
$subcategory = trim($_GET['subcategory'] ?? '');
$fountain = trim($_GET['fountain'] ?? '');
$sign = trim($_GET['sign'] ?? '');
$perPage = intval($_GET['per_page'] ?? 10);

$error = '';
$resultados = [];
$totalResultados = 0;

if ($province || $locality || $subcategory || $fountain || $sign) {
    $queryParams = http_build_query([
        'province' => $province,
        'locality' => $locality,
        'subcategory' => $subcategory,
        'fountain' => $fountain,
        'sign' => $sign,
        'per_page' => $perPage,
        'page' => 1
    ]);

    $url = rtrim($apiBaseUrl, '/') . '/search?' . $queryParams;

    $opts = [
        "http" => [
            "method" => "GET",
            "header" => "Authorization: Basic " . base64_encode("$apiUser:$apiPassword")
        ]
    ];
    $context = stream_context_create($opts);
    $response = @file_get_contents($url, false, $context);

    if ($response === false) {
        $error = "Error al consultar el servicio.";
    } else {
        $data = json_decode($response, true);
        if (isset($data["error"])) {
            $error = htmlspecialchars($data["error"]);
        } else {
            $resultados = $data["results"] ?? [];
            $totalResultados = $data["total"] ?? count($resultados);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Buscar Radios</title>
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css" rel="stylesheet" />
</head>
<body>
<div class="container my-4">
    <h2 class="text-center text-primary mb-4">Buscar Radios</h2>
    <form method="GET" class="row g-3 mb-4">
        <div class="col-md-4">
            <label class="form-label">Provincia</label>
            <input type="text" name="province" class="form-control" value="<?= htmlspecialchars($province) ?>" placeholder="Ingrese provincia">
        </div>
        <div class="col-md-4">
            <label class="form-label">Localidad</label>
            <input type="text" name="locality" class="form-control" value="<?= htmlspecialchars($locality) ?>" placeholder="Ingrese localidad">
        </div>
        <div class="col-md-4">
            <label class="form-label">Subcategoría</label>
            <input type="text" name="subcategory" class="form-control" value="<?= htmlspecialchars($subcategory) ?>" placeholder="Ingrese subcategoría">
        </div>
        <div class="col-md-4">
            <label class="form-label">Fuente</label>
            <input type="text" name="fountain" class="form-control" value="<?= htmlspecialchars($fountain) ?>" placeholder="Ingrese fuente">
        </div>
        <div class="col-md-4">
            <label class="form-label">Señal</label>
            <input type="text" name="sign" class="form-control" value="<?= htmlspecialchars($sign) ?>" placeholder="Ingrese señal">
        </div>
        <div class="col-md-2">
            <label class="form-label">Resultados por página</label>
            <select name="per_page" class="form-select">
                <?php foreach ([10, 25, 50, 100] as $num): ?>
                    <option value="<?= $num ?>" <?= $perPage == $num ? "selected" : "" ?>><?= $num ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <button class="btn btn-primary w-100">Buscar</button>
        </div>
    </form>

    <?php if ($error): ?>
        <div class="alert alert-warning"><?= $error ?></div>
    <?php endif; ?>

    <?php if (!empty($resultados)): ?>
        <h5 class="mb-3">Mostrando <?= count($resultados) ?> de <?= $totalResultados ?> resultados</h5>
        <table id="datatable" class="display table table-striped">
            <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Provincia</th>
                <th>Localidad</th>
                <th>Subcategoría</th>
                <th>Fuente</th>
                <th>Señal</th>
                <th>Frecuencia</th>
                <th>Dirección</th>
                <th>Teléfono</th>
                <th>Email</th>
                <th>Latitud</th>
                <th>Longitud</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($resultados as $r): ?>
                <tr>
                    <td><a href="/controllers/result.php?id=<?= urlencode($r['agente_cultural_id']) ?>" target="_blank"><?= htmlspecialchars($r["agente_cultural_id"]) ?></a></td>
                    <td><?= htmlspecialchars($r["nombre"]) ?></td>
                    <td><?= htmlspecialchars($r["provincia"]) ?></td>
                    <td><?= htmlspecialchars($r["localidad"]) ?></td>
                    <td><?= htmlspecialchars($r["sub_categoria"]) ?></td>
                    <td><?= htmlspecialchars($r["fuente"]) ?></td>
                    <td><?= htmlspecialchars($r["senial"]) ?></td>
                    <td><?= htmlspecialchars($r["frecuencia"]) ?></td>
                    <td><?= htmlspecialchars($r["direccion_descripcion"]) ?></td>
                    <td><?= htmlspecialchars($r["telefono"]) ?></td>
                    <td><?= htmlspecialchars($r["mail"]) ?></td>
                    <td><?= htmlspecialchars($r["latitud"]) ?></td>
                    <td><?= htmlspecialchars($r["longitud"]) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php elseif ($province || $locality || $subcategory || $fountain || $sign): ?>
        <div class="alert alert-info">No se encontraron resultados.</div>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script>
$(document).ready(function () {
    if ($('#datatable').length) {
        $('#datatable').DataTable({
            "language": {
                "search": "Buscar:",
                "lengthMenu": "Mostrar _MENU_ registros por página",
                "zeroRecords": "No se encontraron resultados",
                "info": "Mostrando página _PAGE_ de _PAGES_",
                "infoEmpty": "No hay registros disponibles",
                "infoFiltered": "(filtrado de _MAX_ registros totales)",
                "paginate": {
                    "previous": "Anterior",
                    "next": "Siguiente"
                }
            },
            "pageLength": <?= $perPage ?>
        });
    }
</script>
</body>
</html>
