<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/funciones.php';
requireLogin();
requirePermiso('dashboard.ver');

$pageTitle = 'Dashboard';

// ─── KPIs de Equipos ─────────────────────────────────────────────────────────
$equiposStats = db()->query("
    SELECT
        COUNT(*) AS total,
        SUM(estado = 'OPERATIVO') AS operativos,
        SUM(estado = 'EN_MANTENIMIENTO') AS en_mantenimiento,
        SUM(estado = 'BAJA') AS inoperativos,
        SUM(criticidad = 'CRITICA' AND estado != 'BAJA') AS criticos
    FROM equipos WHERE estado != 'BAJA'
")->fetch();

// ─── KPIs de Fallas ───────────────────────────────────────────────────────────
$fallasStats = db()->query("
    SELECT
        SUM(estado = 'ABIERTA') AS abiertas,
        SUM(estado = 'EN_PROCESO') AS en_proceso,
        SUM(prioridad = 'CRITICA' AND estado IN ('ABIERTA','EN_PROCESO')) AS criticas,
        SUM(CASE
            WHEN prioridad='CRITICA' AND TIMESTAMPDIFF(HOUR, detectado_en, NOW()) > 2 THEN 1
            WHEN prioridad='ALTA'   AND TIMESTAMPDIFF(HOUR, detectado_en, NOW()) > 8 THEN 1
            WHEN prioridad='MEDIA'  AND TIMESTAMPDIFF(HOUR, detectado_en, NOW()) > 24 THEN 1
            WHEN prioridad='BAJA'   AND TIMESTAMPDIFF(HOUR, detectado_en, NOW()) > 72 THEN 1
            ELSE 0 END) AS vencidas
    FROM reportes_fallas WHERE estado IN ('ABIERTA','EN_PROCESO')
")->fetch();

// ─── KPIs de Órdenes de Trabajo ──────────────────────────────────────────────
$otStats = db()->query("
    SELECT
        SUM(estado = 'PENDIENTE') AS pendientes,
        SUM(estado = 'EN_PROCESO') AS en_proceso,
        (SELECT COUNT(*) FROM ordenes_trabajo WHERE estado='COMPLETADA' AND DATE(completado_en)=CURDATE()) AS completadas_hoy
    FROM ordenes_trabajo WHERE estado IN ('PENDIENTE','EN_PROCESO')
")->fetch();

// ─── KPIs de Inventario ───────────────────────────────────────────────────────
$inventStats = db()->query("
    SELECT
        SUM((r.stock_actual - COALESCE(i.reservado, 0)) <= 0) AS agotados,
        SUM((r.stock_actual - COALESCE(i.reservado, 0)) > 0 AND (r.stock_actual - COALESCE(i.reservado, 0)) <= r.stock_minimo) AS criticos
    FROM repuestos r
    LEFT JOIN inventario i ON i.repuesto_id = r.id AND i.bodega_id = 1
")->fetch();

// ─── Disponibilidad del mes (promedio de kpi_diarios) ───────────────────────
$disponibilidad = db()->query("
    SELECT ROUND(AVG(disponibilidad), 1) AS pct
    FROM kpi_diarios
    WHERE MONTH(fecha) = MONTH(CURDATE()) AND YEAR(fecha) = YEAR(CURDATE())
    AND disponibilidad IS NOT NULL
")->fetchColumn();

// ─── Fallas recientes (últimas 6) ────────────────────────────────────────────
$fallasRecientes = db()->query("
    SELECT rf.id, rf.codigo, rf.titulo, rf.prioridad, rf.estado,
           rf.detectado_en, e.nombre AS equipo
    FROM reportes_fallas rf
    LEFT JOIN equipos e ON e.id = rf.equipo_id
    ORDER BY rf.detectado_en DESC
    LIMIT 6
")->fetchAll();

// ─── OTs en proceso (últimas 5) ───────────────────────────────────────────────
$otEnProceso = db()->query("
    SELECT ot.id, ot.codigo, ot.titulo, ot.prioridad, ot.estado,
           e.nombre AS equipo, u.nombre AS asignado
    FROM ordenes_trabajo ot
    LEFT JOIN equipos e ON e.id = ot.equipo_id
    LEFT JOIN usuarios u ON u.id = ot.asignado_a_id
    WHERE ot.estado IN ('PENDIENTE','EN_PROCESO')
    ORDER BY FIELD(ot.prioridad,'CRITICA','ALTA','MEDIA','BAJA'), ot.creado_en
    LIMIT 5
")->fetchAll();

// ─── Datos para gráfico disponibilidad (30 días) ─────────────────────────────
$kpiHistorico = db()->query("
    SELECT fecha, disponibilidad, fallas_reportadas, ordenes_trabajo_cerradas, costo_mantenimiento
    FROM kpi_diarios
    ORDER BY fecha DESC LIMIT 30
")->fetchAll();
$kpiHistorico = array_reverse($kpiHistorico);

// ─── Equipos críticos ─────────────────────────────────────────────────────────
$equiposCriticos = db()->query("
    SELECT e.id, e.nombre, e.codigo_interno, e.estado, e.criticidad, e.horometro_actual
    FROM equipos e
    WHERE e.estado != 'BAJA' AND (e.criticidad = 'CRITICA' OR e.estado != 'OPERATIVO')
    ORDER BY FIELD(e.estado,'BAJA','EN_MANTENIMIENTO','STAND_BY','OPERATIVO')
    LIMIT 5
")->fetchAll();

// Disponibilidad % texto
$pctEquipos = $equiposStats['total'] > 0
    ? round(($equiposStats['operativos'] / $equiposStats['total']) * 100)
    : 0;

include __DIR__ . '/includes/head.php';
include __DIR__ . '/includes/sidebar.php';
include __DIR__ . '/includes/topbar.php';
?>

<!-- ── Quick Actions ──────────────────────────────────────────────────────── -->
<div class="d-flex gap-3 mb-4 flex-wrap">
    <a href="fallas/nueva.php" class="qa-btn">
        <span class="qa-icon">⚠️</span>
        <div><div class="qa-text">Reportar Falla</div><div class="qa-sub">Registro inmediato</div></div>
    </a>
    <a href="partes/form.php" class="qa-btn">
        <span class="qa-icon">📋</span>
        <div><div class="qa-text">Parte Diario</div><div class="qa-sub">Registrar turno</div></div>
    </a>
    <a href="ordenes/nueva.php" class="qa-btn">
        <span class="qa-icon">🔧</span>
        <div><div class="qa-text">Nueva OT</div><div class="qa-sub">Orden de trabajo</div></div>
    </a>
    <a href="combustible/nuevo.php" class="qa-btn">
        <span class="qa-icon">⛽</span>
        <div><div class="qa-text">Abastecimiento</div><div class="qa-sub">Registrar combustible</div></div>
    </a>
    <a href="inventario/index.php" class="qa-btn">
        <span class="qa-icon">📦</span>
        <div><div class="qa-text">Ver Inventario</div><div class="qa-sub">Stock y alertas</div></div>
    </a>
</div>

<!-- ── FILA 1: KPI Cards (estilo prototipo) ───────────────────────────────── -->
<div class="row g-3 mb-4">

    <!-- Disponibilidad -->
    <div class="col-6 col-md-3">
        <div class="kpi-card green">
            <span class="kpi-icon-wrap">✅</span>
            <div class="kpi-label">Disponibilidad</div>
            <div class="kpi-value" style="color:var(--accent2)"><?= $disponibilidad ? $disponibilidad.'%' : '—' ?></div>
            <div class="kpi-sub"><?= $pctEquipos ?>% equipos operativos</div>
        </div>
    </div>

    <!-- OTs Abiertas -->
    <div class="col-6 col-md-3">
        <div class="kpi-card blue">
            <span class="kpi-icon-wrap">🔧</span>
            <div class="kpi-label">OT Abiertas</div>
            <div class="kpi-value" style="color:var(--info)"><?= ($otStats['pendientes'] + $otStats['en_proceso']) ?></div>
            <div class="kpi-sub"><?= $otStats['completadas_hoy'] ?> completadas hoy</div>
        </div>
    </div>

    <!-- Fallas Activas -->
    <div class="col-6 col-md-3">
        <div class="kpi-card orange">
            <span class="kpi-icon-wrap">⚠️</span>
            <div class="kpi-label">Fallas Activas</div>
            <div class="kpi-value" style="color:var(--accent)"><?= ($fallasStats['abiertas'] + $fallasStats['en_proceso']) ?></div>
            <div class="kpi-sub">
                <?php if($fallasStats['criticas'] > 0): ?>
                <?= $fallasStats['criticas'] ?> críticas sin resolver
                <?php else: ?>Sin fallas críticas<?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Stock Crítico -->
    <div class="col-6 col-md-3">
        <div class="kpi-card red">
            <span class="kpi-icon-wrap">📦</span>
            <div class="kpi-label">Stock Crítico</div>
            <div class="kpi-value" style="color:var(--danger)"><?= ($inventStats['agotados'] + $inventStats['criticos']) ?></div>
            <div class="kpi-sub"><?= $inventStats['agotados'] ?> agotados · <?= $inventStats['criticos'] ?> bajo mínimo</div>
        </div>
    </div>

</div>

<!-- ── FILA 2: Alertas + Fallas recientes ────────────────────────────────── -->
<div class="row g-3 mb-4">

    <!-- Alertas -->
    <div class="col-md-4">
        <div class="card-sim h-100">
            <div class="card-header bg-white fw-semibold border-bottom d-flex align-items-center gap-2 px-3 py-2">
                <i class="bi bi-bell-fill text-warning"></i> Alertas del Sistema
            </div>
            <ul class="list-group list-group-flush">
                <?php if($inventStats['agotados'] > 0): ?>
                <li class="list-group-item d-flex align-items-center gap-2 py-2 px-3">
                    <span class="badge bg-danger"><?= $inventStats['agotados'] ?></span>
                    <span>Repuestos agotados</span>
                    <a href="inventario/index.php?estado=agotado" class="ms-auto small text-danger">Ver</a>
                </li>
                <?php endif; ?>
                <?php if($inventStats['criticos'] > 0): ?>
                <li class="list-group-item d-flex align-items-center gap-2 py-2 px-3">
                    <span class="badge bg-warning text-dark"><?= $inventStats['criticos'] ?></span>
                    <span>Repuestos bajo mínimo</span>
                    <a href="inventario/index.php?estado=critico" class="ms-auto small text-warning">Ver</a>
                </li>
                <?php endif; ?>
                <?php if($fallasStats['vencidas'] > 0): ?>
                <li class="list-group-item d-flex align-items-center gap-2 py-2 px-3">
                    <span class="badge bg-dark"><?= $fallasStats['vencidas'] ?></span>
                    <span>Fallas vencidas sin atender</span>
                    <a href="fallas/index.php?vencidas=1" class="ms-auto small">Ver</a>
                </li>
                <?php endif; ?>
                <?php if($equiposStats['en_mantenimiento'] > 0): ?>
                <li class="list-group-item d-flex align-items-center gap-2 py-2 px-3">
                    <span class="badge bg-warning text-dark"><?= $equiposStats['en_mantenimiento'] ?></span>
                    <span>Equipos en mantenimiento</span>
                    <a href="equipos/index.php?estado=EN_MANTENIMIENTO" class="ms-auto small text-warning">Ver</a>
                </li>
                <?php endif; ?>
                <?php if($inventStats['agotados'] == 0 && $inventStats['criticos'] == 0 && $fallasStats['vencidas'] == 0): ?>
                <li class="list-group-item text-center py-4 text-success">
                    <i class="bi bi-check-circle fs-3 d-block mb-1"></i>
                    <span class="small">Sin alertas activas</span>
                </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>

    <!-- Fallas recientes -->
    <div class="col-md-8">
        <div class="card-sim h-100">
            <div class="card-header bg-white fw-semibold border-bottom d-flex justify-content-between align-items-center px-3 py-2">
                <span><i class="bi bi-exclamation-triangle text-danger me-2"></i>Fallas Recientes</span>
                <a href="fallas/index.php" class="btn btn-sm btn-outline-secondary">Ver todas</a>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>Código</th><th>Equipo</th><th>Título</th>
                            <th>Prioridad</th><th>Estado</th><th>Hace</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($fallasRecientes as $f): ?>
                        <tr onclick="location.href='fallas/detalle.php?id=<?= $f['id'] ?>'" style="cursor:pointer">
                            <td class="font-monospace text-muted"><?= h($f['codigo']) ?></td>
                            <td><?= h($f['equipo']) ?></td>
                            <td><?= h(limitar($f['titulo'], 30)) ?></td>
                            <td><?= badgePrioridad($f['prioridad']) ?></td>
                            <td><?= badgeEstadoFalla($f['estado']) ?></td>
                            <td class="text-muted"><?= hace($f['detectado_en']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($fallasRecientes)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">
                            <i class="bi bi-check-circle text-success fs-3 d-block mb-1"></i>Sin fallas recientes
                        </td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ── FILA 3: Gráficos ───────────────────────────────────────────────────── -->
<div class="row g-3 mb-4">
    <div class="col-md-8">
        <div class="card-sim p-3">
            <div class="fw-semibold mb-3 small text-uppercase text-muted">
                <i class="bi bi-graph-up me-1"></i>Disponibilidad de Flota — Últimos 30 días
            </div>
            <canvas id="chartDisp" height="90"></canvas>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card-sim p-3">
            <div class="fw-semibold mb-3 small text-uppercase text-muted">
                <i class="bi bi-pie-chart me-1"></i>Estado Equipos
            </div>
            <canvas id="chartEquipos" height="170"></canvas>
            <div class="d-flex justify-content-center gap-3 mt-2" style="font-size:.78rem">
                <span><span class="badge bg-success">●</span> Operativos</span>
                <span><span class="badge bg-warning">●</span> Mant.</span>
                <span><span class="badge bg-danger">●</span> Inop.</span>
            </div>
        </div>
    </div>
</div>

<!-- ── FILA 4: OTs urgentes + Equipos críticos ───────────────────────────── -->
<div class="row g-3">
    <!-- OTs pendientes/en proceso -->
    <div class="col-md-6">
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom d-flex justify-content-between align-items-center px-3 py-2">
                <span><i class="bi bi-tools text-primary me-2"></i>OTs Urgentes</span>
                <a href="ordenes/kanban.php" class="btn btn-sm btn-outline-primary">Kanban</a>
            </div>
            <?php foreach($otEnProceso as $ot): ?>
            <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom borde-<?= h($ot['prioridad']) ?> bg-white" onclick="location.href='ordenes/detalle.php?id=<?= $ot['id'] ?>'" style="cursor:pointer">
                <div class="flex-grow-1">
                    <div class="fw-semibold small"><?= h($ot['codigo']) ?> — <?= h(limitar($ot['titulo'], 35)) ?></div>
                    <div class="text-muted" style="font-size:.75rem">
                        <i class="bi bi-truck me-1"></i><?= h($ot['equipo']) ?>
                        <?php if($ot['asignado']): ?> · <i class="bi bi-person me-1"></i><?= h($ot['asignado']) ?><?php endif; ?>
                    </div>
                </div>
                <?= badgePrioridad($ot['prioridad']) ?>
                <?= badgeEstadoFalla($ot['estado']) ?>
            </div>
            <?php endforeach; ?>
            <?php if(empty($otEnProceso)): ?>
            <div class="text-center py-4 text-muted small">
                <i class="bi bi-inbox fs-3 d-block mb-1"></i>Sin órdenes pendientes
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Equipos críticos -->
    <div class="col-md-6">
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom d-flex justify-content-between align-items-center px-3 py-2">
                <span><i class="bi bi-truck text-danger me-2"></i>Equipos Críticos</span>
                <a href="equipos/index.php" class="btn btn-sm btn-outline-danger">Ver todos</a>
            </div>
            <?php foreach($equiposCriticos as $eq): ?>
            <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom bg-white"
                 onclick="location.href='equipos/detalle.php?id=<?= $eq['id'] ?>'" style="cursor:pointer">
                <div class="flex-grow-1">
                    <div class="fw-semibold small"><?= h($eq['nombre']) ?></div>
                    <div class="text-muted" style="font-size:.75rem">
                        <?= h($eq['codigo_interno']) ?> · <?= numero($eq['horometro_actual']) ?>h
                    </div>
                </div>
                <?= badgeEstadoEquipo($eq['estado']) ?>
            </div>
            <?php endforeach; ?>
            <?php if(empty($equiposCriticos)): ?>
            <div class="text-center py-4 text-success small">
                <i class="bi bi-check-circle fs-3 d-block mb-1"></i>Todos los equipos operativos
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
$kpiLabels = json_encode(array_column($kpiHistorico, 'fecha'));
$kpiDisp   = json_encode(array_column($kpiHistorico, 'disponibilidad'));

$extraJs = <<<JS
<script>
// Gráfico Disponibilidad
new Chart('chartDisp', {
    type: 'line',
    data: {
        labels: {$kpiLabels},
        datasets: [{
            data: {$kpiDisp},
            borderColor: '#1a237e',
            backgroundColor: 'rgba(26,35,126,.08)',
            tension: .35, fill: true, pointRadius: 3,
        }]
    },
    options: {
        plugins: { legend: { display: false } },
        scales: { y: { min:0, max:100, ticks:{ callback: v=>v+'%' } },
                  x: { ticks:{ maxTicksLimit: 10 } } }
    }
});
// Gráfico Equipos
new Chart('chartEquipos', {
    type: 'doughnut',
    data: {
        labels: ['Operativos','En Mant.','Inoperativos'],
        datasets: [{
            data: [{$equiposStats['operativos']}, {$equiposStats['en_mantenimiento']}, {$equiposStats['inoperativos']}],
            backgroundColor: ['#43a047','#ffd600','#e53935'],
            borderWidth: 2,
        }]
    },
    options: { plugins:{ legend:{display:false} }, cutout:'68%' }
});
</script>
JS;

include __DIR__ . '/includes/footer.php';
?>
