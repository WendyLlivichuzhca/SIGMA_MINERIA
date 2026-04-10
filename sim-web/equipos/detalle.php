<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('equipos.ver', 'index.php');

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

// Cargar equipo
$eq = db()->prepare("
    SELECT e.*,
           cat.nombre AS categoria,
           ub.nombre  AS ubicacion
    FROM equipos e
    LEFT JOIN categorias_equipos cat ON cat.id = e.categoria_id
    LEFT JOIN ubicaciones ub         ON ub.id  = e.ubicacion_id
    WHERE e.id = ?
");
$eq->execute([$id]);
$equipo = $eq->fetch();
if (!$equipo) { flash('danger','Equipo no encontrado.'); header('Location: index.php'); exit; }

// Fallas activas
$fallasActivas = db()->prepare("
    SELECT rf.id, rf.codigo, rf.titulo, rf.prioridad, rf.estado, rf.detectado_en,
           u.nombre AS asignado
    FROM reportes_fallas rf
    LEFT JOIN usuarios u ON u.id = rf.asignado_a_id
    WHERE rf.equipo_id = ? AND rf.estado IN ('ABIERTA','EN_PROCESO')
    ORDER BY FIELD(rf.prioridad,'CRITICA','ALTA','MEDIA','BAJA')
");
$fallasActivas->execute([$id]);
$fallas = $fallasActivas->fetchAll();

// Historial de OTs (últimas 10)
$otHistorial = db()->prepare("
    SELECT ot.id, ot.codigo, ot.titulo, ot.tipo, ot.estado, ot.prioridad,
           ot.completado_en, ot.costo_total, u.nombre AS asignado
    FROM ordenes_trabajo ot
    LEFT JOIN usuarios u ON u.id = ot.asignado_a_id
    WHERE ot.equipo_id = ?
    ORDER BY ot.creado_en DESC LIMIT 10
");
$otHistorial->execute([$id]);
$ots = $otHistorial->fetchAll();

// Últimos registros de combustible
$combustibles = db()->prepare("
    SELECT fecha, galones, costo_total, variacion, horometro
    FROM registros_combustible
    WHERE equipo_id = ?
    ORDER BY fecha DESC LIMIT 5
");
$combustibles->execute([$id]);
$combust = $combustibles->fetchAll();

// KPI del equipo (disponibilidad promedio del mes)
$kpi = db()->prepare("
    SELECT ROUND(AVG(disponibilidad),1) AS disponibilidad,
           ROUND(AVG(mtbf),1) AS mtbf,
           SUM(horas_inactividad) AS horas_paradas,
           SUM(costo_mantenimiento) AS costo_mant
    FROM kpi_diarios
    WHERE equipo_id = ?
    AND MONTH(fecha)=MONTH(CURDATE()) AND YEAR(fecha)=YEAR(CURDATE())
");
$kpi->execute([$id]);
$kpiData = $kpi->fetch();

// Planes de mantenimiento activos
$planes = db()->prepare("
    SELECT pm.id, pm.nombre, pm.tipo, pm.intervalo_horas, pm.proximo_vencimiento, pm.proximo_horometro
    FROM planes_mantenimiento pm
    WHERE pm.equipo_id = ? AND pm.activo = 1
    ORDER BY pm.proximo_vencimiento
");
$planes->execute([$id]);
$planesData = $planes->fetchAll();

// Calcular horas hasta próximo mantenimiento
$horasHasta = null;
if ($equipo['intervalo_mantenimiento_horas'] && $equipo['horometro_ultimo_servicio']) {
    $horasHasta = ($equipo['horometro_ultimo_servicio'] + $equipo['intervalo_mantenimiento_horas']) - $equipo['horometro_actual'];
}
$estMant = estadoMantenimiento($horasHasta);

$pageTitle = h($equipo['nombre']);
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="index.php" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Volver a Equipos
    </a>
    <?php if(esAdmin()): ?>
    <a href="form.php?id=<?= $id ?>" class="btn btn-sm btn-outline-primary">
        <i class="bi bi-pencil me-1"></i>Editar Equipo
    </a>
    <?php endif; ?>
</div>

<!-- Header del equipo -->
<div class="card-sim p-4 mb-3">
    <div class="row align-items-center">
        <div class="col-auto">
            <div style="width:80px;height:80px;background:linear-gradient(135deg,#1a237e,#3949ab);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:2rem;">
                🚛
            </div>
        </div>
        <div class="col">
            <h4 class="fw-bold mb-1"><?= h($equipo['nombre']) ?></h4>
            <div class="text-muted">
                <span class="font-monospace"><?= h($equipo['codigo_interno']) ?></span>
                <?php if($equipo['marca']): ?> · <?= h($equipo['marca']) ?><?php endif; ?>
                <?php if($equipo['modelo']): ?> <?= h($equipo['modelo']) ?><?php endif; ?>
                <?php if($equipo['anio']): ?> (<?= h($equipo['anio']) ?>)<?php endif; ?>
            </div>
            <div class="mt-2 d-flex gap-2 flex-wrap">
                <?= badgeEstadoEquipo($equipo['estado']) ?>
                <?= badgePrioridad($equipo['criticidad']) ?>
                <?php if($equipo['categoria']): ?><span class="badge bg-light text-dark border"><?= h($equipo['categoria']) ?></span><?php endif; ?>
                <?php if($equipo['ubicacion']): ?><span class="badge bg-light text-dark border"><i class="bi bi-geo-alt me-1"></i><?= h($equipo['ubicacion']) ?></span><?php endif; ?>
            </div>
        </div>
        <div class="col-md-4">
            <div class="row g-2 text-center">
                <div class="col-4">
                    <div class="fw-bold fs-5 text-primary"><?= numero($equipo['horometro_actual'],0) ?>h</div>
                    <div class="text-muted" style="font-size:.72rem">Horómetro</div>
                </div>
                <?php if($equipo['odometro_actual']): ?>
                <div class="col-4">
                    <div class="fw-bold fs-5 text-info"><?= numero($equipo['odometro_actual'],0) ?> km</div>
                    <div class="text-muted" style="font-size:.72rem">Odómetro</div>
                </div>
                <?php endif; ?>
                <div class="col-4">
                    <?= badgeMantenimiento($estMant) ?>
                    <div class="text-muted mt-1" style="font-size:.72rem">
                        <?php if($horasHasta !== null): ?>
                        <?= $horasHasta >= 0 ? numero($horasHasta,0).'h para mant.' : abs((int)$horasHasta).'h vencido' ?>
                        <?php else: ?>Sin plan<?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- KPIs del mes -->
<?php if($kpiData['disponibilidad']): ?>
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <div class="fw-bold fs-4 text-success"><?= $kpiData['disponibilidad'] ?>%</div>
            <div class="text-muted small">Disponibilidad mes</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <div class="fw-bold fs-4 text-info"><?= $kpiData['mtbf'] ?? '—' ?>h</div>
            <div class="text-muted small">MTBF</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <div class="fw-bold fs-4 text-warning"><?= numero($kpiData['horas_paradas'] ?? 0, 1) ?>h</div>
            <div class="text-muted small">Horas paradas</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <div class="fw-bold fs-4 text-danger"><?= moneda($kpiData['costo_mant'] ?? 0) ?></div>
            <div class="text-muted small">Costo mantenimiento</div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="row g-3">
    <!-- Fallas activas -->
    <div class="col-md-6">
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom d-flex justify-content-between align-items-center px-3 py-2">
                <span><i class="bi bi-exclamation-triangle text-danger me-2"></i>Fallas Activas (<?= count($fallas) ?>)</span>
                <a href="../fallas/nueva.php?equipo_id=<?= $id ?>" class="btn btn-sm btn-outline-danger">+ Reportar</a>
            </div>
            <?php if(empty($fallas)): ?>
            <div class="text-center py-4 text-success small">
                <i class="bi bi-check-circle fs-2 d-block mb-2"></i>Sin fallas activas
            </div>
            <?php else: ?>
            <?php foreach($fallas as $fl): ?>
            <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom borde-<?= $fl['prioridad'] ?>"
                 onclick="location.href='../fallas/detalle.php?id=<?= $fl['id'] ?>'" style="cursor:pointer">
                <div class="flex-grow-1">
                    <div class="fw-semibold small"><?= h($fl['codigo']) ?> — <?= h(limitar($fl['titulo'],35)) ?></div>
                    <div class="text-muted" style="font-size:.75rem"><?= h($fl['asignado'] ?? 'Sin asignar') ?> · <?= hace($fl['detectado_en']) ?></div>
                </div>
                <?= badgePrioridad($fl['prioridad']) ?>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Planes de mantenimiento -->
    <div class="col-md-6">
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom px-3 py-2">
                <i class="bi bi-calendar-check me-2"></i>Planes de Mantenimiento
            </div>
            <?php if(empty($planesData)): ?>
            <div class="text-center py-4 text-muted small">
                <i class="bi bi-calendar-x fs-2 d-block mb-2 opacity-25"></i>Sin planes activos
            </div>
            <?php else: ?>
            <?php foreach($planesData as $pm): ?>
            <div class="px-3 py-2 border-bottom">
                <div class="fw-semibold small"><?= h($pm['nombre']) ?></div>
                <div class="text-muted" style="font-size:.75rem">
                    <?= h($pm['tipo']) ?>
                    <?php if($pm['intervalo_horas']): ?> · Cada <?= numero($pm['intervalo_horas'],0) ?>h<?php endif; ?>
                    <?php if($pm['proximo_vencimiento']): ?> · Próximo: <?= fechaCorta($pm['proximo_vencimiento']) ?><?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Historial OTs -->
    <div class="col-md-8">
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom d-flex justify-content-between align-items-center px-3 py-2">
                <span><i class="bi bi-tools me-2"></i>Historial Órdenes de Trabajo</span>
                <a href="../ordenes/nueva.php?equipo_id=<?= $id ?>" class="btn btn-sm btn-outline-primary">+ Nueva OT</a>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 small">
                    <thead class="table-light">
                        <tr><th>Código</th><th>Tipo</th><th>Título</th><th>Estado</th><th>Costo</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach($ots as $ot): ?>
                    <tr>
                        <td class="font-monospace"><?= h($ot['codigo']) ?></td>
                        <td><?= h($ot['tipo']) ?></td>
                        <td><?= h(limitar($ot['titulo'],30)) ?></td>
                        <td><?= badgeEstadoFalla($ot['estado']) ?></td>
                        <td><?= moneda($ot['costo_total']) ?></td>
                        <td><a href="../ordenes/detalle.php?id=<?= $ot['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($ots)): ?>
                    <tr><td colspan="6" class="text-center py-4 text-muted">Sin órdenes de trabajo</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Datos técnicos + combustible -->
    <div class="col-md-4">
        <div class="card-sim p-3 mb-3">
            <h6 class="fw-bold mb-3">Datos Técnicos</h6>
            <dl class="row g-1 mb-0 small">
                <dt class="col-6 text-muted">N° Serie</dt>
                <dd class="col-6"><?= h($equipo['numero_serie'] ?? '—') ?></dd>
                <dt class="col-6 text-muted">Motor</dt>
                <dd class="col-6"><?= h($equipo['serie_motor'] ?? '—') ?></dd>
                <dt class="col-6 text-muted">Adquisición</dt>
                <dd class="col-6"><?= fechaCorta($equipo['fecha_adquisicion']) ?></dd>
                <dt class="col-6 text-muted">Costo adquisición</dt>
                <dd class="col-6"><?= $equipo['costo_adquisicion'] ? moneda($equipo['costo_adquisicion']) : '—' ?></dd>
                <dt class="col-6 text-muted">Intervalo mant.</dt>
                <dd class="col-6"><?= $equipo['intervalo_mantenimiento_horas'] ? numero($equipo['intervalo_mantenimiento_horas'],0).'h' : '—' ?></dd>
            </dl>
        </div>

        <?php if(!empty($combust)): ?>
        <div class="card-sim p-3">
            <h6 class="fw-bold mb-2">Últimos Abastecimientos</h6>
            <?php foreach($combust as $c): ?>
            <div class="d-flex justify-content-between align-items-center py-1 border-bottom">
                <div>
                    <div class="small"><?= fechaCorta($c['fecha']) ?></div>
                    <div class="text-muted" style="font-size:.72rem"><?= numero($c['galones'],1) ?> gal · <?= numero($c['horometro'],0) ?>h</div>
                </div>
                <div class="text-end">
                    <div class="small fw-semibold"><?= moneda($c['costo_total']) ?></div>
                    <?php if($c['variacion'] !== null): ?>
                    <div class="<?= $c['variacion'] > 10 ? 'text-danger' : 'text-muted' ?>" style="font-size:.72rem">
                        <?= ($c['variacion']>=0?'+':'').numero($c['variacion'],1) ?>%
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
