<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('combustible.ver', '../dashboard.php');

$pageTitle = 'Registro de Combustible';
$errors = [];

$pagina = max(1, (int)($_GET['pagina'] ?? 1));
$porPagina = 20;
$offset = ($pagina - 1) * $porPagina;
$equipoFlt = (int)($_GET['equipo_id'] ?? 0);
$turnoFlt = strtoupper(trim((string)($_GET['turno'] ?? '')));
$desde = $_GET['desde'] ?? date('Y-m-01');
$hasta = $_GET['hasta'] ?? date('Y-m-d');

$form = [
    'equipo_id' => (string)($_POST['equipo_id'] ?? ''),
    'fecha' => $_POST['fecha'] ?? date('Y-m-d'),
    'turno' => $_POST['turno'] ?? 'DIA',
    'tipo_combustible' => $_POST['tipo_combustible'] ?? 'DIESEL',
    'galones' => $_POST['galones'] ?? '',
    'galones_esperados' => $_POST['galones_esperados'] ?? '',
    'precio_unitario' => $_POST['precio_unitario'] ?? '',
    'horometro' => $_POST['horometro'] ?? '',
    'odometro' => $_POST['odometro'] ?? '',
    'notas' => $_POST['notas'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    if (!puede('combustible.crear')) {
        flash('danger', 'No tienes permiso para registrar combustible.');
        header('Location: index.php');
        exit;
    }

    $equipoId = (int)($form['equipo_id'] ?: 0);
    $galones = (float)($form['galones'] !== '' ? $form['galones'] : 0);
    $fecha = $form['fecha'];

    if (!$equipoId) {
        $errors[] = 'Selecciona un equipo.';
    }
    if ($galones <= 0) {
        $errors[] = 'Los galones deben ser mayores a cero.';
    }
    if (!$fecha) {
        $errors[] = 'La fecha es obligatoria.';
    }

    if (!$errors) {
        try {
            registrarAbastecimientoCombustible([
                'equipo_id' => $equipoId,
                'operador_id' => $_SESSION['usuario_id'],
                'fecha' => $fecha,
                'turno' => $form['turno'],
                'tipo_combustible' => $form['tipo_combustible'],
                'galones' => $form['galones'],
                'precio_unitario' => $form['precio_unitario'],
                'horometro' => $form['horometro'],
                'odometro' => $form['odometro'],
                'galones_esperados' => $form['galones_esperados'],
                'notas' => $form['notas'],
            ], (int)$_SESSION['usuario_id']);

            flash('success', 'Registro de combustible guardado.');
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$filtros = ['rc.fecha BETWEEN ? AND ?'];
$params = [$desde, $hasta];

if ($equipoFlt > 0) {
    $filtros[] = 'rc.equipo_id = ?';
    $params[] = $equipoFlt;
}

if (in_array($turnoFlt, ['DIA', 'NOCHE'], true)) {
    $filtros[] = 'rc.turno = ?';
    $params[] = $turnoFlt;
}

$where = implode(' AND ', $filtros);

$stmtResumen = db()->prepare("
    SELECT
        COALESCE(SUM(rc.galones), 0) AS total_galones,
        COALESCE(SUM(rc.costo_total), 0) AS total_costo,
        AVG(rc.variacion) AS variacion_prom,
        COUNT(*) AS registros,
        SUM(CASE WHEN rc.variacion > 10 THEN 1 ELSE 0 END) AS alertas_sobreconsumo
    FROM registros_combustible rc
    WHERE $where
");
$stmtResumen->execute($params);
$res = $stmtResumen->fetch() ?: [];

$stmtRanking = db()->prepare("
    SELECT
        e.id,
        e.codigo_interno,
        e.nombre,
        COALESCE(SUM(rc.galones), 0) AS galones,
        COALESCE(SUM(rc.costo_total), 0) AS costo
    FROM registros_combustible rc
    INNER JOIN equipos e ON e.id = rc.equipo_id
    WHERE $where
    GROUP BY e.id, e.codigo_interno, e.nombre
    ORDER BY galones DESC, costo DESC
    LIMIT 5
");
$stmtRanking->execute($params);
$ranking = $stmtRanking->fetchAll();

$stmtList = db()->prepare("
    SELECT
        rc.id,
        rc.tipo_combustible,
        rc.turno,
        rc.galones,
        rc.precio_unitario,
        rc.costo_total,
        rc.variacion,
        rc.horometro,
        rc.odometro,
        rc.galones_esperados,
        rc.proveedor,
        rc.fecha,
        e.nombre AS equipo,
        e.codigo_interno AS equipo_codigo,
        u.nombre AS operador
    FROM registros_combustible rc
    LEFT JOIN equipos e ON e.id = rc.equipo_id
    LEFT JOIN usuarios u ON u.id = rc.operador_id
    WHERE $where
    ORDER BY rc.fecha DESC, rc.id DESC
    LIMIT $porPagina OFFSET $offset
");
$stmtList->execute($params);
$registros = $stmtList->fetchAll();

$equipos = db()->query("
    SELECT id, nombre, codigo_interno
    FROM equipos
    WHERE estado != 'BAJA'
    ORDER BY nombre
")->fetchAll();

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="mb-0 fw-bold" style="color: var(--primary)">
            <i class="bi bi-fuel-pump me-2 text-warning"></i>Control de Combustible
        </h4>
        <div class="text-muted small">Registro rapido, monitoreo y desvio por equipo.</div>
    </div>
    <?php if (puede('combustible.crear')): ?>
    <a href="nuevo.php" class="btn btn-outline-warning">
        <i class="bi bi-plus-circle me-1"></i>Registro completo
    </a>
    <?php endif; ?>
</div>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <div class="fw-bold fs-4 text-primary"><?= numero($res['total_galones'] ?? 0, 1) ?></div>
            <div class="text-muted small">Galones totales</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <div class="fw-bold fs-4 text-success"><?= moneda($res['total_costo'] ?? 0) ?></div>
            <div class="text-muted small">Costo total</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <?php $variacionProm = $res['variacion_prom']; ?>
            <div class="fw-bold fs-4 <?= ($variacionProm !== null && $variacionProm > 10) ? 'text-danger' : 'text-secondary' ?>">
                <?= $variacionProm !== null ? numero($variacionProm, 1) . '%' : '--' ?>
            </div>
            <div class="text-muted small">Desvio promedio</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <div class="fw-bold fs-4 text-danger"><?= (int)($res['alertas_sobreconsumo'] ?? 0) ?></div>
            <div class="text-muted small">Alertas de sobreconsumo</div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <?php if (puede('combustible.crear')): ?>
        <div class="card-sim p-3">
            <h6 class="fw-semibold mb-3">
                <i class="bi bi-fuel-pump me-2 text-warning"></i>Registrar abastecimiento
            </h6>

            <?php if ($errors): ?>
            <div class="alert alert-danger py-2">
                <ul class="mb-0 small">
                    <?php foreach ($errors as $error): ?>
                    <li><?= h($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <form method="POST">
                <?= csrfField() ?>

                <div class="mb-2">
                    <label class="form-label small fw-semibold">Equipo</label>
                    <select name="equipo_id" class="form-select form-select-sm" required>
                        <option value="">-- Seleccionar --</option>
                        <?php foreach ($equipos as $eq): ?>
                        <option value="<?= $eq['id'] ?>" <?= $form['equipo_id'] === (string)$eq['id'] ? 'selected' : '' ?>>
                            <?= h($eq['codigo_interno']) ?> - <?= h($eq['nombre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Fecha</label>
                        <input type="date" name="fecha" class="form-control form-control-sm" value="<?= h($form['fecha']) ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Turno</label>
                        <select name="turno" class="form-select form-select-sm">
                            <option value="DIA" <?= $form['turno'] === 'DIA' ? 'selected' : '' ?>>DIA</option>
                            <option value="NOCHE" <?= $form['turno'] === 'NOCHE' ? 'selected' : '' ?>>NOCHE</option>
                        </select>
                    </div>
                </div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tipo de combustible</label>
                    <select name="tipo_combustible" class="form-select form-select-sm">
                        <option value="DIESEL" <?= $form['tipo_combustible'] === 'DIESEL' ? 'selected' : '' ?>>DIESEL</option>
                        <option value="GASOLINA" <?= $form['tipo_combustible'] === 'GASOLINA' ? 'selected' : '' ?>>GASOLINA</option>
                        <option value="GAS" <?= $form['tipo_combustible'] === 'GAS' ? 'selected' : '' ?>>GAS</option>
                    </select>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col">
                        <label class="form-label small fw-semibold">Galones</label>
                        <input type="number" name="galones" class="form-control form-control-sm" step="0.01" min="0" value="<?= h($form['galones']) ?>" required>
                    </div>
                    <div class="col">
                        <label class="form-label small fw-semibold">Esperados</label>
                        <input type="number" name="galones_esperados" class="form-control form-control-sm" step="0.01" min="0" value="<?= h($form['galones_esperados']) ?>" placeholder="Auto si vacio">
                    </div>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col">
                        <label class="form-label small fw-semibold">Precio unitario</label>
                        <input type="number" name="precio_unitario" class="form-control form-control-sm" step="0.0001" min="0" value="<?= h($form['precio_unitario']) ?>">
                    </div>
                    <div class="col">
                        <label class="form-label small fw-semibold">Horometro</label>
                        <input type="number" name="horometro" class="form-control form-control-sm" step="0.01" min="0" value="<?= h($form['horometro']) ?>">
                    </div>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col">
                        <label class="form-label small fw-semibold">Odometro</label>
                        <input type="number" name="odometro" class="form-control form-control-sm" step="0.01" min="0" value="<?= h($form['odometro']) ?>">
                    </div>
                    <div class="col">
                        <label class="form-label small fw-semibold">Notas</label>
                        <input type="text" name="notas" class="form-control form-control-sm" value="<?= h($form['notas']) ?>" placeholder="Observacion breve">
                    </div>
                </div>

                <button type="submit" class="btn btn-warning btn-sm w-100">
                    <i class="bi bi-plus-circle me-1"></i>Registrar
                </button>
            </form>
        </div>
        <?php else: ?>
        <div class="card-sim p-3">
            <h6 class="fw-semibold mb-2">
                <i class="bi bi-shield-lock me-2 text-secondary"></i>Acceso de consulta
            </h6>
            <div class="text-muted small">
                Tu rol puede revisar el consumo y las alertas, pero no registrar nuevos abastecimientos desde esta pantalla.
            </div>
        </div>
        <?php endif; ?>

        <div class="card-sim p-3 mt-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-semibold mb-0">Top consumo</h6>
                <span class="badge text-bg-light">Periodo</span>
            </div>
            <?php if ($ranking): ?>
            <div class="list-group list-group-flush">
                <?php foreach ($ranking as $item): ?>
                <div class="list-group-item px-0">
                    <div class="d-flex justify-content-between gap-2">
                        <div>
                            <div class="fw-semibold"><?= h($item['nombre']) ?></div>
                            <div class="small text-muted"><?= h($item['codigo_interno']) ?></div>
                        </div>
                        <div class="text-end">
                            <div class="fw-semibold"><?= numero($item['galones'], 1) ?> gal</div>
                            <div class="small text-muted"><?= moneda($item['costo']) ?></div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="text-muted small">Aun no hay datos suficientes en el periodo seleccionado.</div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-8">
        <form method="GET" class="card-sim p-3 mb-3">
            <div class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label small mb-1">Desde</label>
                    <input type="date" name="desde" class="form-control form-control-sm" value="<?= h($desde) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1">Hasta</label>
                    <input type="date" name="hasta" class="form-control form-control-sm" value="<?= h($hasta) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-1">Equipo</label>
                    <select name="equipo_id" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        <?php foreach ($equipos as $eq): ?>
                        <option value="<?= $eq['id'] ?>" <?= $equipoFlt === (int)$eq['id'] ? 'selected' : '' ?>>
                            <?= h($eq['nombre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1">Turno</label>
                    <select name="turno" class="form-select form-select-sm">
                        <option value="">Todos</option>
                        <option value="DIA" <?= $turnoFlt === 'DIA' ? 'selected' : '' ?>>DIA</option>
                        <option value="NOCHE" <?= $turnoFlt === 'NOCHE' ? 'selected' : '' ?>>NOCHE</option>
                    </select>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-sm btn-primary">
                        <i class="bi bi-search me-1"></i>Filtrar
                    </button>
                    <a href="index.php" class="btn btn-sm btn-outline-secondary">Limpiar</a>
                </div>
            </div>
        </form>

        <div class="card-sim">
            <div class="table-responsive">
                <table class="table table-hover mb-0 small align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th>
                            <th>Equipo</th>
                            <th>Turno</th>
                            <th>Galones</th>
                            <th>Costo</th>
                            <th>Desvio</th>
                            <th>Detalle</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($registros as $r): ?>
                    <tr class="<?= ($r['variacion'] !== null && $r['variacion'] > 10) ? 'table-warning' : '' ?>">
                        <td>
                            <div><?= fechaCorta($r['fecha']) ?></div>
                            <div class="text-muted"><?= h($r['tipo_combustible']) ?></div>
                        </td>
                        <td>
                            <div><?= h($r['equipo']) ?></div>
                            <div class="text-muted"><?= h($r['equipo_codigo']) ?></div>
                        </td>
                        <td><?= h($r['turno']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= numero($r['galones'], 1) ?> gal</div>
                            <?php if ($r['galones_esperados'] !== null): ?>
                            <div class="text-muted">Esp: <?= numero($r['galones_esperados'], 1) ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div><?= moneda($r['costo_total']) ?></div>
                            <?php if ($r['precio_unitario'] !== null): ?>
                            <div class="text-muted"><?= moneda($r['precio_unitario']) ?>/gal</div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($r['variacion'] !== null): ?>
                            <span class="<?= $r['variacion'] > 10 ? 'text-danger fw-bold' : 'text-muted' ?>">
                                <?= ($r['variacion'] >= 0 ? '+' : '') . numero($r['variacion'], 1) ?>%
                            </span>
                            <?php else: ?>
                            <span class="text-muted">--</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div><?= h($r['operador'] ?: 'Sin operador') ?></div>
                            <?php if ($r['horometro'] !== null): ?>
                            <div class="text-muted">Hor: <?= numero($r['horometro'], 1) ?></div>
                            <?php endif; ?>
                            <?php if ($r['odometro'] !== null): ?>
                            <div class="text-muted">Km: <?= numero($r['odometro'], 1) ?></div>
                            <?php endif; ?>
                            <?php if ($r['proveedor']): ?>
                            <div class="text-muted"><?= h($r['proveedor']) ?></div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$registros): ?>
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">Sin registros en el periodo seleccionado.</td>
                    </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
