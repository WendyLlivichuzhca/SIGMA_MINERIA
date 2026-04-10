<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('equipos.ver', '../dashboard.php');

$pageTitle = 'Equipos';

// ─── Filtros ─────────────────────────────────────────────────────────────────
$buscar    = trim($_GET['buscar'] ?? '');
$estado    = $_GET['estado'] ?? '';
$criticidad= $_GET['criticidad'] ?? '';
$pagina    = max(1, (int)($_GET['pagina'] ?? 1));
$porPagina = 15;
$offset    = ($pagina - 1) * $porPagina;

// ─── Consulta principal ───────────────────────────────────────────────────────
$where  = ["e.estado != 'BAJA'"];
$params = [];

if ($buscar) {
    $where[] = "(e.nombre LIKE ? OR e.codigo_interno LIKE ? OR e.marca LIKE ? OR e.modelo LIKE ?)";
    $params = array_merge($params, ["%$buscar%", "%$buscar%", "%$buscar%", "%$buscar%"]);
}
if ($estado) {
    $where[] = "e.estado = ?";
    $params[] = $estado;
}
if ($criticidad) {
    $where[] = "e.criticidad = ?";
    $params[] = $criticidad;
}

$whereSQL = implode(' AND ', $where);

// Total para paginación
$stmtCount = db()->prepare("SELECT COUNT(*) FROM equipos e WHERE $whereSQL");
$stmtCount->execute($params);
$total = (int)$stmtCount->fetchColumn();

// Equipos
$stmt = db()->prepare("
    SELECT e.id, e.nombre, e.codigo_interno, e.marca, e.modelo,
           e.estado, e.criticidad, e.horometro_actual, e.odometro_actual,
           e.horometro_ultimo_servicio, e.intervalo_mantenimiento_horas,
           cat.nombre AS categoria, ub.nombre AS ubicacion,
           (SELECT COUNT(*) FROM reportes_fallas rf WHERE rf.equipo_id = e.id
            AND rf.estado IN ('ABIERTA','EN_PROCESO')) AS fallas_activas
    FROM equipos e
    LEFT JOIN categorias_equipos cat ON cat.id = e.categoria_id
    LEFT JOIN ubicaciones ub ON ub.id = e.ubicacion_id
    WHERE $whereSQL
    ORDER BY FIELD(e.criticidad,'CRITICA','ALTA','MEDIA','BAJA'), e.nombre
    LIMIT $porPagina OFFSET $offset
");
$stmt->execute($params);
$equipos = $stmt->fetchAll();

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<!-- Toolbar -->
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-start mb-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        <input type="text" name="buscar" class="form-control form-control-sm" style="width:200px"
               placeholder="Buscar equipo..." value="<?= h($buscar) ?>">
        <select name="estado" class="form-select form-select-sm" style="width:160px">
            <option value="">Todos los estados</option>
            <?php foreach(['OPERATIVO','EN_MANTENIMIENTO','STAND_BY','BAJA'] as $est): ?>
            <option value="<?= $est ?>" <?= $estado === $est ? 'selected' : '' ?>><?= str_replace('_',' ',$est) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="criticidad" class="form-select form-select-sm" style="width:130px">
            <option value="">Criticidad</option>
            <?php foreach(['CRITICA','ALTA','MEDIA','BAJA'] as $c): ?>
            <option value="<?= $c ?>" <?= $criticidad === $c ? 'selected' : '' ?>><?= $c ?></option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Limpiar</a>
    </form>
    <?php if(esAdmin()): ?>
    <a href="form.php" class="btn btn-sm btn-success">
        <i class="bi bi-plus-circle me-1"></i>Nuevo Equipo
    </a>
    <?php endif; ?>
</div>

<div class="card-sim">
    <div class="table-responsive">
        <table class="table mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Código</th>
                    <th>Equipo</th>
                    <th>Categoría / Ubicación</th>
                    <th>Horómetro</th>
                    <th>Mant.</th>
                    <th>Estado</th>
                    <th>Criticidad</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($equipos as $eq):
                // Calcular horas hasta mantenimiento
                $horasHasta = null;
                if ($eq['intervalo_mantenimiento_horas'] && $eq['horometro_ultimo_servicio']) {
                    $horasHasta = ($eq['horometro_ultimo_servicio'] + $eq['intervalo_mantenimiento_horas']) - $eq['horometro_actual'];
                }
                $estMant = estadoMantenimiento($horasHasta);
            ?>
            <tr>
                <td class="font-monospace text-muted"><?= h($eq['codigo_interno']) ?></td>
                <td>
                    <div class="fw-semibold"><?= h($eq['nombre']) ?></div>
                    <div class="text-muted"><?= h($eq['marca']) ?> <?= h($eq['modelo']) ?></div>
                    <?php if($eq['fallas_activas'] > 0): ?>
                    <span class="badge bg-danger" style="font-size:.68rem">
                        <i class="bi bi-exclamation-triangle-fill"></i> <?= $eq['fallas_activas'] ?> falla<?= $eq['fallas_activas']>1?'s':'' ?>
                    </span>
                    <?php endif; ?>
                </td>
                <td>
                    <div><?= h($eq['categoria'] ?? '—') ?></div>
                    <div class="text-muted"><?= h($eq['ubicacion'] ?? '—') ?></div>
                </td>
                <td>
                    <div class="fw-semibold"><?= numero($eq['horometro_actual']) ?>h</div>
                    <?php if($eq['odometro_actual']): ?>
                    <div class="text-muted"><?= numero($eq['odometro_actual']) ?> km</div>
                    <?php endif; ?>
                </td>
                <td>
                    <?= badgeMantenimiento($estMant) ?>
                    <?php if($horasHasta !== null): ?>
                    <div class="text-muted mt-1" style="font-size:.72rem">
                        <?= $horasHasta >= 0 ? 'Faltan '.numero($horasHasta).'h' : abs((int)$horasHasta).'h vencido' ?>
                    </div>
                    <?php endif; ?>
                </td>
                <td><?= badgeEstadoEquipo($eq['estado']) ?></td>
                <td><?= badgePrioridad($eq['criticidad']) ?></td>
                <td>
                    <a href="detalle.php?id=<?= $eq['id'] ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-eye"></i>
                    </a>
                    <?php if(esAdmin()): ?>
                    <a href="form.php?id=<?= $eq['id'] ?>" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($equipos)): ?>
            <tr><td colspan="8" class="text-center py-5 text-muted">
                <i class="bi bi-truck fs-2 d-block mb-2"></i>No hay equipos que mostrar
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($total > $porPagina): ?>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center px-3 py-2">
        <small class="text-muted">Mostrando <?= $offset+1 ?>–<?= min($offset+$porPagina,$total) ?> de <?= $total ?> equipos</small>
        <?= paginacion($total, $porPagina, $pagina, 'index.php?buscar='.urlencode($buscar).'&estado='.urlencode($estado).'&criticidad='.urlencode($criticidad)) ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
