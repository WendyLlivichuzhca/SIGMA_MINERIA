<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('planes.ver', '../dashboard.php');

$pageTitle = 'Planes de Mantenimiento Preventivo';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'toggle_activo') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $activo = (int)($_POST['activo'] ?? 0);

        db()->prepare("UPDATE planes_mantenimiento SET activo=?, actualizado_en=NOW() WHERE id=?")
            ->execute([$activo, $planId]);

        flash('success', 'Plan ' . ($activo ? 'activado' : 'desactivado') . ' correctamente.');
        header('Location: index.php');
        exit;
    }

    if ($accion === 'ejecutar') {
        $planId = (int)($_POST['plan_id'] ?? 0);

        try {
            $resultado = ejecutarPlanMantenimiento($planId, (int)$_SESSION['usuario_id']);
            flash('success', 'OT ' . $resultado['codigo'] . ' creada desde el plan preventivo.');

            if (!empty($resultado['warnings'])) {
                flash('warning', implode(' ', $resultado['warnings']));
            }

            header('Location: ../ordenes/detalle.php?id=' . (int)$resultado['orden_id']);
            exit;
        } catch (Throwable $e) {
            flash('danger', 'No se pudo ejecutar el plan: ' . $e->getMessage());
            header('Location: index.php');
            exit;
        }
    }

    header('Location: index.php');
    exit;
}

$buscar = trim($_GET['buscar'] ?? '');
$equipoFlt = (int)($_GET['equipo_id'] ?? 0);
$soloActivos = !isset($_GET['todos']);

$where = ['1=1'];
$params = [];

if ($soloActivos) {
    $where[] = 'pm.activo = 1';
}
if ($buscar !== '') {
    $where[] = '(pm.nombre LIKE ? OR e.nombre LIKE ?)';
    $params[] = '%' . $buscar . '%';
    $params[] = '%' . $buscar . '%';
}
if ($equipoFlt > 0) {
    $where[] = 'pm.equipo_id = ?';
    $params[] = $equipoFlt;
}

$whereSql = implode(' AND ', $where);

$planes = db()->prepare("
    SELECT
        pm.*,
        e.nombre AS equipo,
        e.codigo_interno AS eq_codigo,
        e.horometro_actual,
        e.odometro_actual,
        cat.nombre AS categoria,
        COALESCE(tp.total_tareas, 0) AS total_tareas,
        COALESCE(tp.repuestos_previstos, 0) AS repuestos_previstos
    FROM planes_mantenimiento pm
    LEFT JOIN equipos e ON e.id = pm.equipo_id
    LEFT JOIN categorias_equipos cat ON cat.id = pm.categoria_id
    LEFT JOIN (
        SELECT
            plan_id,
            COUNT(*) AS total_tareas,
            SUM(CASE WHEN repuesto_id IS NOT NULL AND COALESCE(repuesto_cantidad, 0) > 0 THEN 1 ELSE 0 END) AS repuestos_previstos
        FROM tareas_plan_mantenimiento
        GROUP BY plan_id
    ) tp ON tp.plan_id = pm.id
    WHERE $whereSql
    ORDER BY pm.proximo_vencimiento ASC, pm.nombre
");
$planes->execute($params);
$planesData = $planes->fetchAll();

$stats = db()->query("
    SELECT
        COUNT(*) AS total,
        SUM(activo = 1) AS activos,
        SUM(activo = 1 AND proximo_vencimiento < NOW()) AS vencidos,
        SUM(activo = 1 AND proximo_vencimiento BETWEEN NOW() AND DATE_ADD(NOW(), INTERVAL 7 DAY)) AS proximos
    FROM planes_mantenimiento
")->fetch();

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

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <div class="fw-bold fs-4 text-primary"><?= (int)($stats['activos'] ?? 0) ?></div>
            <div class="text-muted small">Planes activos</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <div class="fw-bold fs-4 text-danger"><?= (int)($stats['vencidos'] ?? 0) ?></div>
            <div class="text-muted small">Vencidos</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <div class="fw-bold fs-4 text-warning"><?= (int)($stats['proximos'] ?? 0) ?></div>
            <div class="text-muted small">Proximos 7 dias</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <div class="fw-bold fs-4 text-secondary"><?= (int)($stats['total'] ?? 0) ?></div>
            <div class="text-muted small">Total</div>
        </div>
    </div>
</div>

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        <input type="text" name="buscar" class="form-control form-control-sm" style="width: 220px;" placeholder="Buscar plan, equipo..." value="<?= h($buscar) ?>">
        <select name="equipo_id" class="form-select form-select-sm" style="width: 190px;">
            <option value="">Todos los equipos</option>
            <?php foreach ($equipos as $eq): ?>
            <option value="<?= $eq['id'] ?>" <?= $equipoFlt === (int)$eq['id'] ? 'selected' : '' ?>>
                <?= h($eq['nombre']) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="todos" id="chkTodos" value="1" <?= !$soloActivos ? 'checked' : '' ?>>
            <label class="form-check-label small" for="chkTodos">Mostrar inactivos</label>
        </div>
        <button class="btn btn-sm btn-primary">
            <i class="bi bi-search"></i>
        </button>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Limpiar</a>
    </form>

    <?php if (esSupervisor()): ?>
    <a href="form.php" class="btn btn-sm btn-primary">
        <i class="bi bi-plus-circle me-1"></i>Nuevo plan
    </a>
    <?php endif; ?>
</div>

<div class="card-sim">
    <div class="table-responsive">
        <table class="table table-hover mb-0 small align-middle">
            <thead class="table-light">
                <tr>
                    <th>Plan</th>
                    <th>Equipo</th>
                    <th>Intervalo</th>
                    <th>Checklist previsto</th>
                    <th>Ultima ejecucion</th>
                    <th>Proxima referencia</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($planesData as $p):
                $vencido = !empty($p['activo']) && !empty($p['proximo_vencimiento']) && strtotime($p['proximo_vencimiento']) < time();
                $proximo = !empty($p['activo']) && !empty($p['proximo_vencimiento']) && strtotime($p['proximo_vencimiento']) < strtotime('+7 days') && !$vencido;
            ?>
            <tr class="<?= $vencido ? 'table-danger' : ($proximo ? 'table-warning' : '') ?>">
                <td>
                    <div class="fw-semibold"><?= h($p['nombre']) ?></div>
                    <div class="text-muted"><?= h($p['tipo']) ?></div>
                    <?php if (!empty($p['descripcion'])): ?>
                    <div class="text-muted"><?= h(limitar($p['descripcion'], 60)) ?></div>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (!empty($p['equipo'])): ?>
                    <a href="../equipos/detalle.php?id=<?= $p['equipo_id'] ?>" class="text-decoration-none">
                        <div class="fw-semibold"><?= h($p['equipo']) ?></div>
                        <div class="text-muted"><?= h($p['eq_codigo']) ?></div>
                    </a>
                    <?php else: ?>
                    <span class="text-muted"><?= h($p['categoria'] ?? 'Todos') ?></span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if (!empty($p['intervalo_horas'])): ?><div><?= numero($p['intervalo_horas'], 0) ?> h</div><?php endif; ?>
                    <?php if (!empty($p['intervalo_km'])): ?><div><?= numero($p['intervalo_km'], 0) ?> km</div><?php endif; ?>
                    <?php if (!empty($p['intervalo_dias'])): ?><div><?= (int)$p['intervalo_dias'] ?> dias</div><?php endif; ?>
                </td>
                <td>
                    <div class="fw-semibold"><?= (int)$p['total_tareas'] ?> tareas</div>
                    <div class="text-muted"><?= (int)$p['repuestos_previstos'] ?> repuestos previstos</div>
                </td>
                <td>
                    <?= !empty($p['ultima_ejecucion']) ? fechaHora($p['ultima_ejecucion']) : '<span class="text-muted">Nunca</span>' ?>
                </td>
                <td>
                    <?php if (!empty($p['proximo_vencimiento'])): ?>
                    <div class="fw-semibold <?= $vencido ? 'text-danger' : ($proximo ? 'text-warning' : '') ?>">
                        <?= fechaHora($p['proximo_vencimiento']) ?>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($p['proximo_horometro'])): ?>
                    <div class="text-muted">Hor: <?= numero($p['proximo_horometro'], 0) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($p['proximo_km'])): ?>
                    <div class="text-muted">Km: <?= numero($p['proximo_km'], 0) ?></div>
                    <?php endif; ?>
                    <?php if (empty($p['proximo_vencimiento']) && empty($p['proximo_horometro']) && empty($p['proximo_km'])): ?>
                    <span class="text-muted">--</span>
                    <?php endif; ?>
                </td>
                <td>
                    <span class="badge bg-<?= !empty($p['activo']) ? 'success' : 'secondary' ?>">
                        <?= !empty($p['activo']) ? 'Activo' : 'Inactivo' ?>
                    </span>
                    <?php if ($vencido): ?>
                    <span class="badge bg-danger ms-1">VENCIDO</span>
                    <?php elseif ($proximo): ?>
                    <span class="badge bg-warning text-dark ms-1">PROXIMO</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div class="d-flex gap-1">
                        <?php if (esSupervisor()): ?>
                        <a href="form.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-secondary" title="Editar">
                            <i class="bi bi-pencil"></i>
                        </a>

                        <?php if (!empty($p['activo']) && !empty($p['equipo_id'])): ?>
                        <form method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="accion" value="ejecutar">
                            <input type="hidden" name="plan_id" value="<?= $p['id'] ?>">
                            <button type="submit" class="btn btn-sm btn-outline-success" title="Generar OT"
                                onclick="return confirm('Generar OT preventiva con checklist y reservas previstas para este plan?')">
                                <i class="bi bi-play-circle"></i>
                            </button>
                        </form>
                        <?php endif; ?>

                        <form method="POST" class="d-inline">
                            <?= csrfField() ?>
                            <input type="hidden" name="accion" value="toggle_activo">
                            <input type="hidden" name="plan_id" value="<?= $p['id'] ?>">
                            <input type="hidden" name="activo" value="<?= !empty($p['activo']) ? 0 : 1 ?>">
                            <button type="submit" class="btn btn-sm btn-outline-<?= !empty($p['activo']) ? 'warning' : 'success' ?>" title="<?= !empty($p['activo']) ? 'Desactivar' : 'Activar' ?>">
                                <i class="bi bi-<?= !empty($p['activo']) ? 'pause-circle' : 'play-circle' ?>"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$planesData): ?>
            <tr>
                <td colspan="8" class="text-center py-5 text-muted">
                    <i class="bi bi-calendar-check fs-2 d-block mb-2"></i>Sin planes de mantenimiento
                </td>
            </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
