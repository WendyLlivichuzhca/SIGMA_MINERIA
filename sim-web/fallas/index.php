<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('fallas.ver', '../dashboard.php');

$pageTitle = 'Fallas';

$buscar   = trim($_GET['buscar'] ?? '');
$estado   = $_GET['estado'] ?? '';
$prioridad= $_GET['prioridad'] ?? '';
$vencidas = isset($_GET['vencidas']);
$pagina   = max(1, (int)($_GET['pagina'] ?? 1));
$porPagina = 20;
$offset   = ($pagina - 1) * $porPagina;

$where  = ["1=1"];
$params = [];

if ($buscar) {
    $where[] = "(rf.codigo LIKE ? OR rf.titulo LIKE ? OR e.nombre LIKE ?)";
    $params  = array_merge($params, ["%$buscar%", "%$buscar%", "%$buscar%"]);
}
if ($estado) {
    $where[] = "rf.estado = ?";
    $params[] = $estado;
} else {
    // Por defecto mostrar activas
    $where[] = "rf.estado IN ('ABIERTA','EN_PROCESO','RESUELTA')";
}
if ($prioridad) {
    $where[] = "rf.prioridad = ?";
    $params[] = $prioridad;
}
if ($vencidas) {
    $where[] = "(
        (rf.prioridad='CRITICA' AND TIMESTAMPDIFF(HOUR, rf.detectado_en, NOW()) > 2) OR
        (rf.prioridad='ALTA'   AND TIMESTAMPDIFF(HOUR, rf.detectado_en, NOW()) > 8) OR
        (rf.prioridad='MEDIA'  AND TIMESTAMPDIFF(HOUR, rf.detectado_en, NOW()) > 24) OR
        (rf.prioridad='BAJA'   AND TIMESTAMPDIFF(HOUR, rf.detectado_en, NOW()) > 72)
    ) AND rf.estado IN ('ABIERTA','EN_PROCESO')";
}

$whereSQL = implode(' AND ', $where);

$stmtCount = db()->prepare("
    SELECT COUNT(*) FROM reportes_fallas rf
    LEFT JOIN equipos e ON e.id = rf.equipo_id
    WHERE $whereSQL
");
$stmtCount->execute($params);
$total = (int)$stmtCount->fetchColumn();

$stmt = db()->prepare("
    SELECT rf.id, rf.codigo, rf.titulo, rf.tipo_falla, rf.prioridad, rf.estado,
           rf.detectado_en, rf.resuelto_en, rf.horas_inactividad,
           e.nombre AS equipo, e.codigo_interno AS equipo_codigo,
           u.nombre AS asignado,
           rep.nombre AS reportado_por,
           CASE
               WHEN rf.prioridad='CRITICA' AND TIMESTAMPDIFF(HOUR,rf.detectado_en,NOW())>2 AND rf.estado IN('ABIERTA','EN_PROCESO') THEN 1
               WHEN rf.prioridad='ALTA'   AND TIMESTAMPDIFF(HOUR,rf.detectado_en,NOW())>8 AND rf.estado IN('ABIERTA','EN_PROCESO') THEN 1
               WHEN rf.prioridad='MEDIA'  AND TIMESTAMPDIFF(HOUR,rf.detectado_en,NOW())>24 AND rf.estado IN('ABIERTA','EN_PROCESO') THEN 1
               WHEN rf.prioridad='BAJA'   AND TIMESTAMPDIFF(HOUR,rf.detectado_en,NOW())>72 AND rf.estado IN('ABIERTA','EN_PROCESO') THEN 1
               ELSE 0 END AS es_vencida
    FROM reportes_fallas rf
    LEFT JOIN equipos e ON e.id = rf.equipo_id
    LEFT JOIN usuarios u ON u.id = rf.asignado_a_id
    LEFT JOIN usuarios rep ON rep.id = rf.reportado_por_id
    WHERE $whereSQL
    ORDER BY FIELD(rf.prioridad,'CRITICA','ALTA','MEDIA','BAJA'), rf.detectado_en DESC
    LIMIT $porPagina OFFSET $offset
");
$stmt->execute($params);
$fallas = $stmt->fetchAll();

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-start mb-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
        <input type="text" name="buscar" class="form-control form-control-sm" style="width:200px"
               placeholder="Buscar código, equipo..." value="<?= h($buscar) ?>">
        <select name="estado" class="form-select form-select-sm" style="width:150px">
            <option value="">Activas</option>
            <?php foreach(['ABIERTA','EN_PROCESO','RESUELTA','CERRADA','CANCELADA'] as $e): ?>
            <option value="<?= $e ?>" <?= $estado===$e?'selected':'' ?>><?= str_replace('_',' ',$e) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="prioridad" class="form-select form-select-sm" style="width:120px">
            <option value="">Prioridad</option>
            <?php foreach(['CRITICA','ALTA','MEDIA','BAJA'] as $p): ?>
            <option value="<?= $p ?>" <?= $prioridad===$p?'selected':'' ?>><?= $p ?></option>
            <?php endforeach; ?>
        </select>
        <div class="form-check mb-0">
            <input class="form-check-input" type="checkbox" name="vencidas" id="venc" <?= $vencidas?'checked':'' ?>>
            <label class="form-check-label small" for="venc">Solo vencidas</label>
        </div>
        <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Limpiar</a>
    </form>
    <a href="nueva.php" class="btn btn-sm btn-danger">
        <i class="bi bi-plus-circle me-1"></i>Reportar Falla
    </a>
</div>

<div class="card-sim">
    <div class="table-responsive">
        <table class="table mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Código</th><th>Equipo</th><th>Tipo</th><th>Título</th>
                    <th>Prioridad</th><th>Estado</th><th>Asignado</th>
                    <th>Detectado</th><th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($fallas as $f): ?>
            <tr class="<?= $f['es_vencida'] ? 'table-danger' : '' ?>">
                <td class="font-monospace"><?= h($f['codigo']) ?></td>
                <td>
                    <div class="fw-semibold"><?= h($f['equipo']) ?></div>
                    <div class="text-muted"><?= h($f['equipo_codigo']) ?></div>
                </td>
                <td><?= h(str_replace('_',' ',$f['tipo_falla'])) ?></td>
                <td>
                    <?= h(limitar($f['titulo'], 35)) ?>
                    <?php if($f['es_vencida']): ?>
                    <span class="badge bg-dark ms-1" style="font-size:.65rem">VENCIDA</span>
                    <?php endif; ?>
                </td>
                <td><?= badgePrioridad($f['prioridad']) ?></td>
                <td><?= badgeEstadoFalla($f['estado']) ?></td>
                <td><?= h($f['asignado'] ?? '—') ?></td>
                <td><?= fechaHora($f['detectado_en']) ?></td>
                <td>
                    <a href="detalle.php?id=<?= $f['id'] ?>" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-eye"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($fallas)): ?>
            <tr><td colspan="9" class="text-center py-5 text-muted">
                <i class="bi bi-check-circle text-success fs-2 d-block mb-2"></i>Sin fallas registradas
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($total > $porPagina): ?>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center px-3 py-2">
        <small class="text-muted">Mostrando <?= $offset+1 ?>–<?= min($offset+$porPagina,$total) ?> de <?= $total ?></small>
        <?= paginacion($total, $porPagina, $pagina, "index.php?buscar=".urlencode($buscar)."&estado=".urlencode($estado)."&prioridad=".urlencode($prioridad)) ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
