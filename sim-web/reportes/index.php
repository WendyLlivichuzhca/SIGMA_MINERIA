<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('reportes.ver', '../dashboard.php');

$pageTitle = 'Reportes y KPIs';

$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');
$equipoId = (int)($_GET['equipo_id'] ?? 0);
$export = $_GET['export'] ?? '';

$equipos = db()->query("
    SELECT id, nombre, codigo_interno
    FROM equipos
    WHERE estado != 'BAJA'
    ORDER BY nombre
")->fetchAll();

function enviarCsv(string $nombreArchivo, array $cabeceras, array $filas): void {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename=' . $nombreArchivo);
    $out = fopen('php://output', 'w');
    fwrite($out, chr(0xEF) . chr(0xBB) . chr(0xBF));
    fputcsv($out, $cabeceras);
    foreach ($filas as $fila) {
        fputcsv($out, $fila);
    }
    fclose($out);
    exit;
}

$condKpi = ['kd.fecha BETWEEN ? AND ?'];
$paramsKpi = [$desde, $hasta];
$condOt = ['DATE(COALESCE(ot.completado_en, ot.creado_en)) BETWEEN ? AND ?'];
$paramsOt = [$desde, $hasta];
$condFallas = ['DATE(rf.detectado_en) BETWEEN ? AND ?'];
$paramsFallas = [$desde, $hasta];
$condComb = ['rc.fecha BETWEEN ? AND ?'];
$paramsComb = [$desde, $hasta];

if ($equipoId > 0) {
    $condKpi[] = 'kd.equipo_id = ?';
    $paramsKpi[] = $equipoId;
    $condOt[] = 'ot.equipo_id = ?';
    $paramsOt[] = $equipoId;
    $condFallas[] = 'rf.equipo_id = ?';
    $paramsFallas[] = $equipoId;
    $condComb[] = 'rc.equipo_id = ?';
    $paramsComb[] = $equipoId;
}

$whereKpi = implode(' AND ', $condKpi);
$whereOt = implode(' AND ', $condOt);
$whereFallas = implode(' AND ', $condFallas);
$whereComb = implode(' AND ', $condComb);

if ($export !== '') {
    if ($export === 'kpi') {
        $stmt = db()->prepare("
            SELECT fecha, turno, disponibilidad, mtbf, mttr, horas_inactividad, horas_productivas,
                   combustible_consumido, costo_combustible, costo_mantenimiento,
                   ordenes_trabajo_abiertas, ordenes_trabajo_cerradas, fallas_reportadas
            FROM kpi_diarios kd
            WHERE $whereKpi
            ORDER BY fecha ASC
        ");
        $stmt->execute($paramsKpi);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [
                $r['fecha'],
                $r['turno'],
                $r['disponibilidad'],
                $r['mtbf'],
                $r['mttr'],
                $r['horas_inactividad'],
                $r['horas_productivas'],
                $r['combustible_consumido'],
                $r['costo_combustible'],
                $r['costo_mantenimiento'],
                $r['ordenes_trabajo_abiertas'],
                $r['ordenes_trabajo_cerradas'],
                $r['fallas_reportadas'],
            ];
        }
        enviarCsv('sim_kpis.csv', ['Fecha', 'Turno', 'Disponibilidad', 'MTBF', 'MTTR', 'Horas inactividad', 'Horas productivas', 'Combustible', 'Costo combustible', 'Costo mantenimiento', 'OT abiertas', 'OT cerradas', 'Fallas'], $rows);
    }

    if ($export === 'fallas') {
        $stmt = db()->prepare("
            SELECT rf.codigo, e.codigo_interno, e.nombre, rf.tipo, rf.prioridad, rf.estado,
                   rf.titulo, rf.horas_inactividad, rf.detectado_en
            FROM reportes_fallas rf
            INNER JOIN equipos e ON e.id = rf.equipo_id
            WHERE $whereFallas
            ORDER BY rf.detectado_en DESC
        ");
        $stmt->execute($paramsFallas);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [$r['codigo'], $r['codigo_interno'], $r['nombre'], $r['tipo'], $r['prioridad'], $r['estado'], $r['titulo'], $r['horas_inactividad'], $r['detectado_en']];
        }
        enviarCsv('sim_fallas.csv', ['Codigo', 'Equipo codigo', 'Equipo', 'Tipo', 'Prioridad', 'Estado', 'Titulo', 'Horas inactividad', 'Detectado en'], $rows);
    }

    if ($export === 'ordenes') {
        $stmt = db()->prepare("
            SELECT ot.codigo, e.codigo_interno, e.nombre, ot.tipo, ot.prioridad, ot.estado,
                   ot.horas_reales, ot.horas_inactividad, ot.costo_total, ot.completado_en
            FROM ordenes_trabajo ot
            INNER JOIN equipos e ON e.id = ot.equipo_id
            WHERE $whereOt
            ORDER BY COALESCE(ot.completado_en, ot.creado_en) DESC
        ");
        $stmt->execute($paramsOt);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [$r['codigo'], $r['codigo_interno'], $r['nombre'], $r['tipo'], $r['prioridad'], $r['estado'], $r['horas_reales'], $r['horas_inactividad'], $r['costo_total'], $r['completado_en']];
        }
        enviarCsv('sim_ordenes.csv', ['Codigo', 'Equipo codigo', 'Equipo', 'Tipo', 'Prioridad', 'Estado', 'Horas reales', 'Horas inactividad', 'Costo total', 'Completado en'], $rows);
    }

    if ($export === 'combustible') {
        $stmt = db()->prepare("
            SELECT rc.fecha, rc.turno, e.codigo_interno, e.nombre, rc.tipo_combustible, rc.galones,
                   rc.galones_esperados, rc.variacion, rc.costo_total
            FROM registros_combustible rc
            INNER JOIN equipos e ON e.id = rc.equipo_id
            WHERE $whereComb
            ORDER BY rc.fecha DESC, rc.id DESC
        ");
        $stmt->execute($paramsComb);
        $rows = [];
        foreach ($stmt->fetchAll() as $r) {
            $rows[] = [$r['fecha'], $r['turno'], $r['codigo_interno'], $r['nombre'], $r['tipo_combustible'], $r['galones'], $r['galones_esperados'], $r['variacion'], $r['costo_total']];
        }
        enviarCsv('sim_combustible.csv', ['Fecha', 'Turno', 'Equipo codigo', 'Equipo', 'Combustible', 'Galones', 'Esperados', 'Variacion', 'Costo total'], $rows);
    }
}

$stmtResumen = db()->prepare("
    SELECT
        ROUND(AVG(kd.disponibilidad), 1) AS disponibilidad,
        ROUND(AVG(kd.mtbf), 1) AS mtbf,
        ROUND(AVG(kd.mttr), 1) AS mttr,
        COALESCE(SUM(kd.fallas_reportadas), 0) AS total_fallas,
        COALESCE(SUM(kd.ordenes_trabajo_cerradas), 0) AS total_ot,
        COALESCE(SUM(kd.costo_mantenimiento), 0) AS costo_mant,
        COALESCE(SUM(kd.costo_combustible), 0) AS costo_comb
    FROM kpi_diarios kd
    WHERE $whereKpi
");
$stmtResumen->execute($paramsKpi);
$resumen = $stmtResumen->fetch() ?: [];

$stmtHistorico = db()->prepare("
    SELECT
        kd.fecha,
        ROUND(AVG(kd.disponibilidad), 2) AS disponibilidad,
        COALESCE(SUM(kd.fallas_reportadas), 0) AS fallas_reportadas,
        COALESCE(SUM(kd.ordenes_trabajo_cerradas), 0) AS ordenes_trabajo_cerradas,
        COALESCE(SUM(kd.costo_mantenimiento), 0) AS costo_mantenimiento,
        COALESCE(SUM(kd.costo_combustible), 0) AS costo_combustible
    FROM kpi_diarios kd
    WHERE $whereKpi
    GROUP BY kd.fecha
    ORDER BY kd.fecha ASC
");
$stmtHistorico->execute($paramsKpi);
$historico = $stmtHistorico->fetchAll();

$stmtTopEquipos = db()->prepare("
    SELECT
        e.nombre,
        e.codigo_interno,
        COUNT(rf.id) AS total_fallas,
        COALESCE(SUM(rf.horas_inactividad), 0) AS horas_paradas
    FROM reportes_fallas rf
    INNER JOIN equipos e ON e.id = rf.equipo_id
    WHERE $whereFallas
    GROUP BY e.id, e.nombre, e.codigo_interno
    ORDER BY total_fallas DESC, horas_paradas DESC
    LIMIT 5
");
$stmtTopEquipos->execute($paramsFallas);
$topEquipos = $stmtTopEquipos->fetchAll();

$stmtFallasRec = db()->prepare("
    SELECT rf.titulo, COUNT(*) AS repeticiones, COALESCE(SUM(rf.horas_inactividad), 0) AS horas_paradas
    FROM reportes_fallas rf
    WHERE $whereFallas
      AND rf.titulo IS NOT NULL
      AND rf.titulo != ''
    GROUP BY rf.titulo
    ORDER BY repeticiones DESC, horas_paradas DESC
    LIMIT 5
");
$stmtFallasRec->execute($paramsFallas);
$fallasRecurrentes = $stmtFallasRec->fetchAll();

$stmtOtTipo = db()->prepare("
    SELECT ot.tipo, COUNT(*) AS total, COALESCE(SUM(ot.costo_total), 0) AS costo
    FROM ordenes_trabajo ot
    WHERE $whereOt
      AND ot.estado = 'COMPLETADA'
    GROUP BY ot.tipo
    ORDER BY total DESC
");
$stmtOtTipo->execute($paramsOt);
$otsPorTipo = $stmtOtTipo->fetchAll();

$stmtCombTop = db()->prepare("
    SELECT e.nombre, COALESCE(SUM(rc.galones), 0) AS galones, COALESCE(SUM(rc.costo_total), 0) AS costo
    FROM registros_combustible rc
    INNER JOIN equipos e ON e.id = rc.equipo_id
    WHERE $whereComb
    GROUP BY e.id, e.nombre
    ORDER BY galones DESC
    LIMIT 5
");
$stmtCombTop->execute($paramsComb);
$topCombustible = $stmtCombTop->fetchAll();

$stmtPreventivo = db()->prepare("
    SELECT
        COUNT(*) AS total_prev,
        SUM(CASE WHEN ot.estado = 'COMPLETADA' THEN 1 ELSE 0 END) AS cumplidas
    FROM ordenes_trabajo ot
    WHERE $whereOt
      AND ot.tipo = 'PREVENTIVO'
");
$stmtPreventivo->execute($paramsOt);
$prevStats = $stmtPreventivo->fetch() ?: ['total_prev' => 0, 'cumplidas' => 0];
$cumplimientoPrev = ((int)$prevStats['total_prev'] > 0) ? round((((int)$prevStats['cumplidas']) / ((int)$prevStats['total_prev'])) * 100, 1) : null;

$stockCritico = (int)(db()->query("
    SELECT COUNT(*)
    FROM repuestos r
    LEFT JOIN inventario i ON i.repuesto_id = r.id AND i.bodega_id = 1
    WHERE r.stock_minimo > 0
      AND (r.stock_actual - COALESCE(i.reservado, 0)) <= r.stock_minimo
")->fetchColumn() ?? 0);

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
        <div>
            <label class="form-label small mb-1">Desde</label>
            <input type="date" name="desde" class="form-control form-control-sm" value="<?= h($desde) ?>">
        </div>
        <div>
            <label class="form-label small mb-1">Hasta</label>
            <input type="date" name="hasta" class="form-control form-control-sm" value="<?= h($hasta) ?>">
        </div>
        <div>
            <label class="form-label small mb-1">Equipo</label>
            <select name="equipo_id" class="form-select form-select-sm" style="min-width: 200px;">
                <option value="">Toda la operacion</option>
                <?php foreach ($equipos as $eq): ?>
                <option value="<?= $eq['id'] ?>" <?= $equipoId === (int)$eq['id'] ? 'selected' : '' ?>>
                    <?= h($eq['codigo_interno']) ?> - <?= h($eq['nombre']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="btn btn-sm btn-primary">
            <i class="bi bi-search me-1"></i>Filtrar
        </button>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Limpiar</a>
    </form>

    <div class="d-flex gap-2 flex-wrap">
        <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'kpi'])) ?>" class="btn btn-sm btn-outline-primary">Exportar KPI</a>
        <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'fallas'])) ?>" class="btn btn-sm btn-outline-danger">Exportar fallas</a>
        <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'ordenes'])) ?>" class="btn btn-sm btn-outline-success">Exportar OT</a>
        <a href="?<?= http_build_query(array_merge($_GET, ['export' => 'combustible'])) ?>" class="btn btn-sm btn-outline-warning">Exportar combustible</a>
    </div>
</div>

<div class="row g-2 mb-4">
    <?php
    $cards = [
        ['label' => 'Disponibilidad', 'val' => (($resumen['disponibilidad'] ?? null) !== null ? numero($resumen['disponibilidad'], 1) . '%' : '--'), 'color' => 'primary', 'icon' => 'activity'],
        ['label' => 'MTBF promedio', 'val' => (($resumen['mtbf'] ?? null) !== null ? numero($resumen['mtbf'], 1) . ' h' : '--'), 'color' => 'success', 'icon' => 'arrow-repeat'],
        ['label' => 'MTTR promedio', 'val' => (($resumen['mttr'] ?? null) !== null ? numero($resumen['mttr'], 1) . ' h' : '--'), 'color' => 'info', 'icon' => 'clock-history'],
        ['label' => 'Fallas', 'val' => (int)($resumen['total_fallas'] ?? 0), 'color' => 'danger', 'icon' => 'exclamation-triangle'],
        ['label' => 'Costo mant.', 'val' => moneda($resumen['costo_mant'] ?? 0), 'color' => 'warning', 'icon' => 'currency-dollar'],
        ['label' => 'Costo comb.', 'val' => moneda($resumen['costo_comb'] ?? 0), 'color' => 'secondary', 'icon' => 'fuel-pump'],
        ['label' => 'Cumplimiento prev.', 'val' => $cumplimientoPrev !== null ? numero($cumplimientoPrev, 1) . '%' : '--', 'color' => 'success', 'icon' => 'clipboard-check'],
        ['label' => 'Stock critico', 'val' => $stockCritico, 'color' => 'dark', 'icon' => 'boxes'],
    ];
    foreach ($cards as $card):
    ?>
    <div class="col-6 col-md-3 col-xl">
        <div class="kpi-card text-center">
            <i class="bi bi-<?= $card['icon'] ?> text-<?= $card['color'] ?> fs-4 mb-1 d-block"></i>
            <div class="fw-bold fs-5 text-<?= $card['color'] ?>"><?= $card['val'] ?></div>
            <div class="text-muted" style="font-size:.72rem"><?= $card['label'] ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card-sim p-3">
            <div class="fw-semibold small text-uppercase text-muted mb-3">Disponibilidad</div>
            <canvas id="chartDisp" height="110"></canvas>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card-sim p-3">
            <div class="fw-semibold small text-uppercase text-muted mb-3">Fallas reportadas</div>
            <canvas id="chartFallas" height="110"></canvas>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card-sim p-3">
            <div class="fw-semibold small text-uppercase text-muted mb-3">Costo de mantenimiento</div>
            <canvas id="chartCostos" height="110"></canvas>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card-sim p-3">
            <div class="fw-semibold small text-uppercase text-muted mb-3">OT cerradas</div>
            <canvas id="chartOT" height="110"></canvas>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-4">
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom px-3 py-2">
                <i class="bi bi-trophy me-2 text-warning"></i>Equipos con mas fallas
            </div>
            <table class="table small mb-0">
                <thead class="table-light">
                    <tr><th>Equipo</th><th class="text-end">Fallas</th><th class="text-end">H. parada</th></tr>
                </thead>
                <tbody>
                <?php foreach ($topEquipos as $eq): ?>
                <tr>
                    <td>
                        <div class="fw-semibold"><?= h(limitar($eq['nombre'], 22)) ?></div>
                        <div class="text-muted"><?= h($eq['codigo_interno']) ?></div>
                    </td>
                    <td class="text-end fw-bold text-danger"><?= $eq['total_fallas'] ?></td>
                    <td class="text-end text-muted"><?= numero($eq['horas_paradas'], 1) ?> h</td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$topEquipos): ?>
                <tr><td colspan="3" class="text-center py-3 text-muted">Sin datos</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom px-3 py-2">
                <i class="bi bi-arrow-repeat me-2 text-danger"></i>Fallas recurrentes
            </div>
            <table class="table small mb-0">
                <thead class="table-light">
                    <tr><th>Falla</th><th class="text-end">Veces</th><th class="text-end">H. parada</th></tr>
                </thead>
                <tbody>
                <?php foreach ($fallasRecurrentes as $falla): ?>
                <tr>
                    <td><?= h(limitar($falla['titulo'], 28)) ?></td>
                    <td class="text-end fw-bold"><?= $falla['repeticiones'] ?></td>
                    <td class="text-end text-muted"><?= numero($falla['horas_paradas'], 1) ?> h</td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$fallasRecurrentes): ?>
                <tr><td colspan="3" class="text-center py-3 text-muted">Sin datos</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom px-3 py-2">
                <i class="bi bi-fuel-pump me-2 text-warning"></i>Consumo combustible
            </div>
            <table class="table small mb-0">
                <thead class="table-light">
                    <tr><th>Equipo</th><th class="text-end">Galones</th><th class="text-end">Costo</th></tr>
                </thead>
                <tbody>
                <?php foreach ($topCombustible as $cb): ?>
                <tr>
                    <td><?= h(limitar($cb['nombre'], 24)) ?></td>
                    <td class="text-end fw-bold"><?= numero($cb['galones'], 1) ?></td>
                    <td class="text-end text-muted"><?= moneda($cb['costo']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$topCombustible): ?>
                <tr><td colspan="3" class="text-center py-3 text-muted">Sin datos</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="row g-3 mt-1">
    <div class="col-md-6">
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom px-3 py-2">
                <i class="bi bi-tools me-2 text-primary"></i>OT completadas por tipo
            </div>
            <table class="table small mb-0">
                <thead class="table-light">
                    <tr><th>Tipo</th><th class="text-end">Total</th><th class="text-end">Costo</th></tr>
                </thead>
                <tbody>
                <?php foreach ($otsPorTipo as $ot): ?>
                <tr>
                    <td><?= h(str_replace('_', ' ', $ot['tipo'])) ?></td>
                    <td class="text-end fw-bold"><?= $ot['total'] ?></td>
                    <td class="text-end text-muted"><?= moneda($ot['costo']) ?></td>
                </tr>
                <?php endforeach; ?>
                <?php if (!$otsPorTipo): ?>
                <tr><td colspan="3" class="text-center py-3 text-muted">Sin datos</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card-sim p-3 h-100">
            <div class="fw-semibold small text-uppercase text-muted mb-3">Lectura gerencial</div>
            <ul class="small text-muted mb-0">
                <li>La disponibilidad resume el comportamiento operativo del periodo filtrado.</li>
                <li>El cumplimiento preventivo compara OT preventivas completadas contra las generadas.</li>
                <li>El stock critico ya considera repuestos reservados, no solo el stock bruto.</li>
                <li>Las exportaciones CSV salen con el mismo filtro de fechas y equipo aplicado en pantalla.</li>
            </ul>
        </div>
    </div>
</div>

<?php
$labels = json_encode(array_column($historico, 'fecha'));
$dispData = json_encode(array_map('floatval', array_column($historico, 'disponibilidad')));
$fallasData = json_encode(array_map('intval', array_column($historico, 'fallas_reportadas')));
$costosData = json_encode(array_map('floatval', array_column($historico, 'costo_mantenimiento')));
$otData = json_encode(array_map('intval', array_column($historico, 'ordenes_trabajo_cerradas')));

$extraJs = <<<JS
<script>
const labels = {$labels};
const opts = { plugins: { legend: { display: false } }, scales: { x: { ticks: { maxTicksLimit: 10 } } } };

new Chart('chartDisp', {
    type: 'line',
    data: { labels, datasets: [{ data: {$dispData}, borderColor: '#1a237e', backgroundColor: 'rgba(26,35,126,.08)', fill: true, tension: .3 }] },
    options: { ...opts, scales: { ...opts.scales, y: { min: 0, max: 100 } } }
});

new Chart('chartFallas', {
    type: 'bar',
    data: { labels, datasets: [{ data: {$fallasData}, backgroundColor: '#ef5350' }] },
    options: opts
});

new Chart('chartCostos', {
    type: 'bar',
    data: { labels, datasets: [{ data: {$costosData}, backgroundColor: '#ffd600' }] },
    options: opts
});

new Chart('chartOT', {
    type: 'bar',
    data: { labels, datasets: [{ data: {$otData}, backgroundColor: '#43a047' }] },
    options: opts
});
</script>
JS;

include __DIR__ . '/../includes/footer.php';
?>
