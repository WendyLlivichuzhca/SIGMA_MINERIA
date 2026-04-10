<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();

$pageTitle = 'Notificaciones';
$uid = (int)$_SESSION['usuario_id'];

// ─── POST: marcar como leída ──────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'marcar_leida') {
        $nid = (int)($_POST['notif_id'] ?? 0);
        db()->prepare("UPDATE notificaciones SET leido=1, leido_en=NOW() WHERE id=? AND usuario_id=?")
           ->execute([$nid, $uid]);
    }

    if ($accion === 'marcar_todas') {
        db()->prepare("UPDATE notificaciones SET leido=1, leido_en=NOW() WHERE usuario_id=? AND leido=0")
           ->execute([$uid]);
        flash('success', 'Todas las notificaciones marcadas como leídas.');
    }

    header('Location: index.php'); exit;
}

// ─── Cargar notificaciones ────────────────────────────────────────────────────
$notifs = db()->prepare("
    SELECT * FROM notificaciones
    WHERE usuario_id = ?
    ORDER BY creado_en DESC
    LIMIT 100
");
$notifs->execute([$uid]);
$notifsData = $notifs->fetchAll();

$sinLeer = array_filter($notifsData, function ($n) {
    return !$n['leido'];
});

// Iconos y colores por tipo
$tipoIcono = [
    'FALLA'        => ['icon'=>'⚠️', 'class'=>'critical'],
    'OT'           => ['icon'=>'🔧', 'class'=>'warning'],
    'STOCK'        => ['icon'=>'📦', 'class'=>'critical'],
    'PLAN'         => ['icon'=>'📅', 'class'=>'warning'],
    'COMPRA'       => ['icon'=>'🛒', 'class'=>'info'],
    'SISTEMA'      => ['icon'=>'⚙️', 'class'=>'info'],
    'COMBUSTIBLE'  => ['icon'=>'⛽', 'class'=>'warning'],
];

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <span class="badge badge-red me-2"><?= count($sinLeer) ?> sin leer</span>
        <span class="badge badge-gray"><?= count($notifsData) ?> total</span>
    </div>
    <?php if(count($sinLeer) > 0): ?>
    <form method="POST" class="d-inline">
        <?= csrfField() ?>
        <input type="hidden" name="accion" value="marcar_todas">
        <button type="submit" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-check2-all me-1"></i>Marcar todas como leídas
        </button>
    </form>
    <?php endif; ?>
</div>

<?php if(empty($notifsData)): ?>
<div class="card p-5 text-center">
    <div style="font-size:56px;margin-bottom:12px;">🔔</div>
    <div class="fw-bold" style="font-size:16px;color:var(--primary)">Sin notificaciones</div>
    <div class="text-muted mt-1">Estás al día. Las alertas del sistema aparecerán aquí.</div>
</div>
<?php else: ?>

<div class="d-flex flex-column gap-2">
<?php foreach($notifsData as $n):
    $config = $tipoIcono[$n['tipo']] ?? ['icon'=>'🔔','class'=>'info'];
    $leido  = (bool)$n['leido'];
?>
<div class="alert-item <?= $leido ? '' : $config['class'] ?>"
     style="<?= $leido ? 'background:#f8fafc;border-color:#e2e8f0;opacity:.75' : '' ?>">
    <div class="d-flex align-items-start gap-3">
        <span style="font-size:22px;line-height:1.2"><?= $config['icon'] ?></span>
        <div class="flex-grow-1">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <div class="alert-title"><?= h($n['titulo']) ?></div>
                    <div class="alert-desc mt-1"><?= h($n['mensaje']) ?></div>
                </div>
                <?php if(!$leido): ?>
                <span class="badge badge-red ms-2" style="flex-shrink:0">Nueva</span>
                <?php endif; ?>
            </div>
            <div class="d-flex align-items-center justify-content-between mt-2">
                <span class="alert-time">
                    <i class="bi bi-clock me-1"></i><?= hace($n['creado_en']) ?>
                    · <?= fechaHora($n['creado_en']) ?>
                </span>
                <?php if(!$leido): ?>
                <form method="POST" class="d-inline ms-2">
                    <?= csrfField() ?>
                    <input type="hidden" name="accion" value="marcar_leida">
                    <input type="hidden" name="notif_id" value="<?= $n['id'] ?>">
                    <button type="submit" class="btn btn-sm"
                            style="font-size:11px;padding:3px 10px;background:#fff;border:1px solid var(--border)">
                        <i class="bi bi-check2"></i> Marcar leída
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
