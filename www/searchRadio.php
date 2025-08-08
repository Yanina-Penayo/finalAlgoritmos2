<?php
session_start();
require_once __DIR__ . '/../models/funciones.php';

$emailUsuario = $_SESSION['email'] ?? 'desconocido';

$province = trim($_GET['provincia'] ?? '');
$locality = trim($_GET['localidad'] ?? '');
$subcategory = trim($_GET['subcategoria'] ?? '');
$fountain = trim($_GET['fuente'] ?? '');
$sign = trim($_GET['senial'] ?? '');
$perPage = intval($_GET['per_page'] ?? 10);

$error = '';
$resultados = [];
$totalResultados = 0;

try {
    $pdo = getConnection();

    if (!empty($_GET)) {
        $where = [];
        $params = [];

        if ($province !== '') {
            $where[] = 'provincias.detail LIKE :provincia';
            $params[':provincia'] = "%$province%";
        }
        if ($locality !== '') {
            $where[] = 'localidades.detail LIKE :localidad';
            $params[':localidad'] = "%$locality%";
        }
        if ($subcategory !== '') {
            $where[] = 'subcategorias.detail LIKE :subcategoria';
            $params[':subcategoria'] = "%$subcategory%";
        }
        if ($fountain !== '') {
            $where[] = 'fuentes.detail LIKE :fuente';
            $params[':fuente'] = "%$fountain%";
        }
        if ($sign !== '') {
            $where[] = 'agentes_culturales.detail LIKE :senial';
            $params[':senial'] = "%$sign%";
        }

        $whereSQL = '';
        if (count($where) > 0) {
            $whereSQL = 'WHERE ' . implode(' AND ', $where);
        }

        $sql = "
        SELECT 
            agentes_culturales.id_agente_cultural AS id_agente_cultural,
            IFNULL(agentes_culturales.detail, 'sin información') AS detail,
            IFNULL(provincias.detail, 'sin información') AS provincia,
            IFNULL(localidades.detail, 'sin información') AS localidad,
            IFNULL(subcategorias.detail, 'sin información') AS subcategoria,
            IFNULL(fuentes.detail, 'sin información') AS fuente,
            IFNULL(seniales.detail, 'sin información') AS senial,
            IFNULL(datos.frecuencia, 'sin información') AS frecuencia,
            IFNULL(domicilios.calle, 'sin información') AS calle,
            IFNULL(datos.telefono, 'sin información') AS telefono,
            IFNULL(datos.email, 'sin información') AS email,
            IFNULL(domicilios.latitud, 'sin información') AS latitud,
            IFNULL(domicilios.longitud, 'sin información') AS longitud
        FROM agentes_culturales
        LEFT JOIN domicilios ON agentes_culturales.id_domicilio = domicilios.id_domicilio
        LEFT JOIN localidades ON domicilios.id_localidad = localidades.id_localidad
        LEFT JOIN provincias ON localidades.id_provincia = provincias.id_provincia
        LEFT JOIN subcategorias ON agentes_culturales.id_subcategoria = subcategorias.id_subcategoria
        LEFT JOIN fuentes ON agentes_culturales.id_fuente = fuentes.id_fuente
        LEFT JOIN datos ON agentes_culturales.id_dato = datos.id_dato
        LEFT JOIN seniales ON agentes_culturales.id_senial = seniales.id_senial
        $whereSQL
        LIMIT :perPage
        ";

        $stmt = $pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val, PDO::PARAM_STR);
        }
        $stmt->bindValue(':perPage', $perPage, PDO::PARAM_INT);

        $stmt->execute();
        $resultados = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $totalResultados = count($resultados);
    }

} catch (PDOException $e) {
    $error = 'Error en la base de datos: ' . $e->getMessage();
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
            <input type="text" name="provincia" class="form-control" value="<?= htmlspecialchars($province) ?>" placeholder="Ingrese provincia">
        </div>
        <div class="col-md-4">
            <label class="form-label">Localidad</label>
            <input type="text" name="localidad" class="form-control" value="<?= htmlspecialchars($locality) ?>" placeholder="Ingrese localidad">
        </div>
        <div class="col-md-4">
            <label class="form-label">Subcategoría</label>
            <input type="text" name="subcategoria" class="form-control" value="<?= htmlspecialchars($subcategory) ?>" placeholder="Ingrese subcategoría">
        </div>
        <div class="col-md-4">
            <label class="form-label">Fuente</label>
            <input type="text" name="fuente" class="form-control" value="<?= htmlspecialchars($fountain) ?>" placeholder="Ingrese fuente">
        </div>
        <div class="col-md-4">
            <label class="form-label">Señal</label>
            <input type="text" name="senial" class="form-control" value="<?= htmlspecialchars($sign) ?>" placeholder="Ingrese señal">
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
        <div class="alert alert-warning"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!empty($_GET) && !empty($resultados)): ?>
        <h5 class="mb-3">Mostrando <?= count($resultados) ?> resultados</h5>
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
                    <td><a href="result.php?id=<?= urlencode($r['id_agente_cultural']) ?>" target="_blank"><?= htmlspecialchars($r['id_agente_cultural']) ?></a></td>
                    <td><?= htmlspecialchars($r['detail']) ?></td>
                    <td><?= htmlspecialchars($r['provincia']) ?></td>
                    <td><?= htmlspecialchars($r['localidad']) ?></td>
                    <td><?= htmlspecialchars($r['subcategoria']) ?></td>
                    <td><?= htmlspecialchars($r['fuente']) ?></td>
                    <td><?= htmlspecialchars($r['senial']) ?></td>
                    <td><?= htmlspecialchars($r['frecuencia']) ?></td>
                    <td><?= htmlspecialchars($r['calle']) ?></td>
                    <td><?= htmlspecialchars($r['telefono']) ?></td>
                    <td><?= htmlspecialchars($r['email']) ?></td>
                    <td><?= htmlspecialchars($r['latitud']) ?></td>
                    <td><?= htmlspecialchars($r['longitud']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php elseif (!empty($_GET)): ?>
        <div class="alert alert-info">No se encontraron resultados.</div>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
<script>
$(document).ready(function () {
    if ($('#datatable').length) {
        $('#datatable').DataTable({
            language: {
                search: "Buscar:",
                lengthMenu: "Mostrar _MENU_ registros por página",
                zeroRecords: "No se encontraron resultados",
                info: "Mostrando página _PAGE_ de _PAGES_",
                infoEmpty: "No hay registros disponibles",
                infoFiltered: "(filtrado de _MAX_ registros totales)",
                paginate: {
                    previous: "Anterior",
                    next: "Siguiente"
                }
            },
            pageLength: <?= $perPage ?>
        });
    }
});
</script>
</body>
</html>
