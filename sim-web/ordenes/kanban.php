<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('ordenes.ver', '../dashboard.php');

$pageTitle = 'Órdenes de Trabajo — Kanban';

// Manejar acción de cambio de estado vía POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion'])) {
    verificarCsrf();
    $otId   = (int)($_POST['ot_id'] ?? 0);
    $accion = $_POST['accion'];

    if ($otId) {
        switch ($accion) {
            case 'iniciar':
                db()->prepare("UPDATE ordenes_trabajo SET estado='EN_PROCESO', iniciado_en=NOW() WHERE id=? AND estado='PENDIENTE'")
                   ->execute([$otId]);
                flash('success', 'OT iniciada correctamente.');
                break;
            case 'completar':
                db()->prepare("UPDATE ordenes_trabajo SET estado='COMPLETADA', completado_en=NOW() WHERE id=? AND estado='EN_PROCESO'")
                   ->execute([$otId]);
                // Actualizar falla relacionada si existe
                $ot = db()->prepare("SELECT * FROM ordenes_trabajo WHERE id=?")->execute([$otId]);
                flash('success', 'OT completada correctamente.');
                break;
        }
    }
    header('Location: kanban.php');
    exit;
}

// Obtener todas las OTs agrupadas por estado
function obtenerOTs(string $estado): array {
    $stmt = db()->prepare("
        SELECT ot.id, ot.codigo, ot.titulo, ot.tipo, ot.prioridad, ot.estado,
               ot.programado_en, ot.iniciado_en, ot.completado_en,
               e.nombre AS equipo, u.nombre AS asignado,
               (SELECT COUNT(*) FROM checklists_ordenes_trabajo c WHERE c.orden_trabajo_id = ot.id) AS total_check,
               (SELECT COUNT(*) FROM checklists_ordenes_trabajo c WHERE c.orden_trabajo_id = ot.id AND c.completado=1) AS check_ok
        FROM ordenes_trabajo ot
        LEFT JOIN equipos e ON e.id = ot.equipo_id
        LEFT JOIN usuarios u ON u.id = ot.asignado_a_id
        WHERE ot.estado = ?
        ORDER BY FIELD(ot.prioridad,'CRITICA','ALTA','MEDIA','BAJA'), ot.creado_en
        LIMIT 30
    ");
    $stmt->execute([$estado]);
    return $stmt->fetchAll();
}

$columnas = [
    'PENDIENTE'  => ['label'=>'Pendiente',  'color'=>'secondary', 'icon'=>'clock',        'btn'=>'iniciar',   'btn_label'=>'Iniciar',    'btn_class'=>'btn-outline-primary'],
    'EN_PROCESO' => ['label'=>'En Proceso', 'color'=>'primary',   'icon'=>'play-circle',  'btn'=>'completar', 'btn_label'=>'Completar',  'btn_class'=>'btn-outline-success'],
    'COMPLETADA' => ['label'=>'Completada', 'color'=>'success',   'icon'=>'check-circle', 'btn'=>null,        'btn_label'=>null,         'btn_class'=>null],
    'CANCELADA'  => ['label'=>'Cancelada',  'color'=>'danger',    'icon'=>'x-circle',     'btn'=>null,        'btn_label'=>null,         'btn_class'=>null],
];

$ots = [];
foreach (array_keys($columnas) as $est) {
    $ots[$est] = obtenerOTs($est);
}

$extraCss = "
.kanban-wrapper { display: flex; gap: 1rem; overflow-x: auto; padding-bottom: 1rem; }
.kanban-col-wrap { min-width: 260px; flex: 1; }
.kanban-header { border-radius: .6rem .6rem 0 0; padding: .6rem 1rem; font-weight:600; font-size:.85rem; }
.kanban-body { background:#f8f9ff; border-radius:0 0 .6rem .6rem; padding:.6rem; min-height:400px; }
";

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div class="text-muted small">
        Total activas: <strong><?= count($ots['PENDIENTE']) + count($ots['EN_PROCESO']) ?></strong>
    </div>
    <?php if(esSupervisor()): ?>
    <a href="nueva.php" class="btn btn-sm btn-primary">
        <i class="bi bi-plus-circle me-1"></i>Nueva OT
    </a>
    <?php endif; ?>
</div>

<div class="kanban-wrapper">
<?php foreach($columnas as $estado => $meta): ?>
<div class="kanban-col-wrap">
    <div class="kanban-header bg-<?= $meta['color'] ?> bg-opacity-15 border border-<?= $meta['color'] ?> border-opacity-25">
        <i class="bi bi-<?= $meta['icon'] ?> me-2 text-<?= $meta['color'] ?>"></i>
        <?= $meta['label'] ?>
        <span class="badge bg-<?= $meta['color'] ?> ms-2"><?= count($ots[$estado]) ?></span>
    </div>
    <div class="kanban-body">
        <?php foreach($ots[$estado] as $ot):
            $pctCheck = $ot['total_check'] > 0 ? round(($ot['check_ok'] / $ot['total_check']) * 100) : null;
        ?>
        <div class="kanban-card card mb-2 p-0 borde-<?= $ot['prioridad'] ?>">
            <div class="card-body p-2" onclick="location.href='detalle.php?id=<?= $ot['id'] ?>'" style="cursor:pointer">
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <span class="font-monospace text-muted" style="font-size:.72rem"><?= h($ot['codigo']) ?></span>
                    <?= badgePrioridad($ot['prioridad']) ?>
                </div>
                <div class="fw-semibold mb-1" style="font-size:.88rem; line-height:1.3"><?= h(limitar($ot['titulo'], 45)) ?></div>
                <div class="text-muted" style="font-size:.75rem">
                    <i class="bi bi-truck me-1"></i><?= h($ot['equipo'] ?? '—') ?>
                </div>
                <?php if($ot['asignado']): ?>
                <div class="text-muted" style="font-size:.73rem">
                    <i class="bi bi-person me-1"></i><?= h($ot['asignado']) ?>
                </div>
                <?php endif; ?>
                <?php if($pctCheck !== null): ?>
                <div class="mt-2">
                    <div class="progress" style="height:4px">
                        <div class="progress-bar bg-success" style="width:<?= $pctCheck ?>%"></div>
                    </div>
                    <span class="text-muted" style="font-size:.7rem"><?= $pctCheck ?>% checklist (<?= $ot['check_ok'] ?>/<?= $ot['total_check'] ?>)</span>
                </div>
                <?php endif; ?>
            </div>
            <?php if($meta['btn']): ?>
            <div class="card-footer bg-transparent p-1 border-top">
                <form method="POST" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="ot_id" value="<?= $ot['id'] ?>">
                    <input type="hidden" name="accion" value="<?= $meta['btn'] ?>">
                    <button type="submit" class="btn btn-sm <?= $meta['btn_class'] ?> w-100"
                            onclick="return confirm('¿<?= $meta['btn_label'] ?> esta OT?')">
                        <?= $meta['btn_label'] ?>
                    </button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php if(empty($ots[$estado])): ?>
        <div class="text-center text-muted py-5" style="font-size:.83rem">
            <i class="bi bi-inbox fs-2 d-block mb-2 opacity-25"></i>Sin órdenes
        </div>
        <?php endif; ?>
    </div>
</div>
<?php endforeach; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
