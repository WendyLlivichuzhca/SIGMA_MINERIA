<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('fallas.ver', 'index.php');

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

// Manejar acciones POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'cambiar_estado') {
        $nuevoEstado = $_POST['nuevo_estado'] ?? '';
        $estadosValidos = ['ABIERTA','EN_PROCESO','RESUELTA','CERRADA','CANCELADA'];
        if (in_array($nuevoEstado, $estadosValidos)) {
            $sql = "UPDATE reportes_fallas SET estado=?, actualizado_en=NOW()";
            $params = [$nuevoEstado];
            if ($nuevoEstado === 'RESUELTA') {
                $sql .= ", resuelto_en=NOW()";
            }
            $sql .= " WHERE id=?";
            $params[] = $id;
            db()->prepare($sql)->execute($params);
            flash('success', 'Estado actualizado a: ' . str_replace('_', ' ', $nuevoEstado));
        }
    } elseif ($accion === 'asignar') {
        $tecnicoId = (int)($_POST['tecnico_id'] ?? 0);
        db()->prepare("UPDATE reportes_fallas SET asignado_a_id=?, estado='EN_PROCESO', actualizado_en=NOW() WHERE id=?")
           ->execute([$tecnicoId ?: null, $id]);
        flash('success', 'Técnico asignado correctamente.');
    } elseif ($accion === 'comentario') {
        $causa   = trim($_POST['causa_raiz'] ?? '');
        $accion2 = trim($_POST['accion_correctiva'] ?? '');
        db()->prepare("UPDATE reportes_fallas SET causa_raiz=?, accion_correctiva=?, actualizado_en=NOW() WHERE id=?")
           ->execute([$causa ?: null, $accion2 ?: null, $id]);
        flash('success', 'Análisis guardado.');
    }

    header("Location: detalle.php?id=$id");
    exit;
}

// Cargar falla
$falla = db()->prepare("
    SELECT rf.*, e.nombre AS equipo, e.codigo_interno AS eq_codigo,
           u1.nombre AS reportado_nombre,
           u2.nombre AS asignado_nombre,
           ub.nombre AS ubicacion
    FROM reportes_fallas rf
    LEFT JOIN equipos e      ON e.id  = rf.equipo_id
    LEFT JOIN usuarios u1   ON u1.id = rf.reportado_por_id
    LEFT JOIN usuarios u2   ON u2.id = rf.asignado_a_id
    LEFT JOIN ubicaciones ub ON ub.id = rf.ubicacion_id
    WHERE rf.id = ?
");
$falla->execute([$id]);
$f = $falla->fetch();
if (!$f) { flash('danger','Falla no encontrada.'); header('Location: index.php'); exit; }

$fotosFalla = !empty($f['fotos']) ? json_decode($f['fotos'], true) : [];
if (!is_array($fotosFalla)) {
    $fotosFalla = [];
}

// OTs relacionadas
$otsRelacionadas = db()->prepare("
    SELECT ot.id, ot.codigo, ot.titulo, ot.estado, ot.prioridad,
           u.nombre AS asignado
    FROM ordenes_trabajo ot
    LEFT JOIN usuarios u ON u.id = ot.asignado_a_id
    WHERE ot.reporte_falla_id = ?
    ORDER BY ot.creado_en DESC
");
$otsRelacionadas->execute([$id]);
$ots = $otsRelacionadas->fetchAll();

// Técnicos disponibles
$tecnicos = db()->query("
    SELECT u.id, u.nombre FROM usuarios u
    JOIN roles r ON r.id = u.rol_id
    WHERE r.nombre IN ('Mecanico','Supervisor','Admin') AND u.activo = 1
    ORDER BY u.nombre
")->fetchAll();

$pageTitle = 'Detalle Falla ' . h($f['codigo']);
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <a href="index.php" class="btn btn-sm btn-outline-secondary me-2">
            <i class="bi bi-arrow-left me-1"></i>Volver
        </a>
        <span class="font-monospace text-muted"><?= h($f['codigo']) ?></span>
    </div>
    <div class="d-flex gap-2">
        <?php if(esSupervisor()): ?>
        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAsignar">
            <i class="bi bi-person-check me-1"></i>Asignar
        </button>
        <?php endif; ?>
        <?php if(esSupervisor()): ?>
        <div class="dropdown">
            <button class="btn btn-sm btn-primary dropdown-toggle" data-bs-toggle="dropdown">
                Cambiar Estado
            </button>
            <ul class="dropdown-menu">
                <?php foreach(['ABIERTA','EN_PROCESO','RESUELTA','CERRADA','CANCELADA'] as $est): ?>
                <?php if($est !== $f['estado']): ?>
                <li>
                    <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="accion" value="cambiar_estado">
                        <input type="hidden" name="nuevo_estado" value="<?= $est ?>">
                        <button type="submit" class="dropdown-item"><?= str_replace('_',' ',$est) ?></button>
                    </form>
                </li>
                <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        <a href="../ordenes/nueva.php?falla_id=<?= $id ?>" class="btn btn-sm btn-success">
            <i class="bi bi-tools me-1"></i>Crear OT
        </a>
    </div>
</div>

<div class="row g-3">
    <!-- Columna principal -->
    <div class="col-md-8">
        <!-- Header card -->
        <div class="card-sim p-4 mb-3 border-start border-4 border-<?= $f['prioridad']==='CRITICA'?'danger':($f['prioridad']==='ALTA'?'warning':'info') ?> rounded-0 rounded-end">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <h5 class="fw-bold mb-0"><?= h($f['titulo']) ?></h5>
                <div class="d-flex gap-2">
                    <?= badgePrioridad($f['prioridad']) ?>
                    <?= badgeEstadoFalla($f['estado']) ?>
                </div>
            </div>
            <div class="text-muted small mb-3">
                <i class="bi bi-truck me-1"></i><strong><?= h($f['equipo']) ?></strong>
                (<?= h($f['eq_codigo']) ?>)
                <?php if($f['ubicacion']): ?> — <i class="bi bi-geo-alt me-1"></i><?= h($f['ubicacion']) ?><?php endif; ?>
            </div>

            <div class="mb-3">
                <label class="small text-uppercase fw-semibold text-muted">Descripción</label>
                <p class="mb-0"><?= nl2br(h($f['descripcion'])) ?></p>
            </div>

            <?php if(!empty($fotosFalla)): ?>
            <div class="mb-3">
                <label class="small text-uppercase fw-semibold text-muted">Evidencia</label>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach($fotosFalla as $foto): ?>
                    <a href="<?= h(assetUrl($foto)) ?>" class="btn btn-sm btn-outline-secondary" target="_blank">
                        <i class="bi bi-paperclip me-1"></i><?= h(basename($foto)) ?>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="row g-2 text-sm">
                <div class="col-6 col-md-3">
                    <div class="text-muted small">Tipo Falla</div>
                    <div class="fw-semibold"><?= str_replace('_',' ', h($f['tipo_falla'])) ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted small">Impacto Producción</div>
                    <div class="fw-semibold"><?= h($f['impacto_produccion'] ?? '—') ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted small">Horas Inactividad</div>
                    <div class="fw-semibold"><?= $f['horas_inactividad'] ? numero($f['horas_inactividad'],1).'h' : '—' ?></div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="text-muted small">Detectado</div>
                    <div class="fw-semibold"><?= fechaHora($f['detectado_en']) ?></div>
                </div>
            </div>
        </div>

        <!-- Análisis de Causa Raíz -->
        <div class="card-sim p-3 mb-3">
            <h6 class="fw-bold mb-3"><i class="bi bi-search me-2"></i>Análisis de Causa Raíz</h6>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="accion" value="comentario">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Causa Raíz</label>
                    <textarea name="causa_raiz" class="form-control form-control-sm" rows="3"
                              placeholder="Describe la causa raíz de la falla..."><?= h($f['causa_raiz'] ?? '') ?></textarea>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Acción Correctiva</label>
                    <textarea name="accion_correctiva" class="form-control form-control-sm" rows="3"
                              placeholder="Describe las acciones correctivas tomadas..."><?= h($f['accion_correctiva'] ?? '') ?></textarea>
                </div>
                <?php if(esMecanico()): ?>
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="bi bi-save me-1"></i>Guardar Análisis
                </button>
                <?php endif; ?>
            </form>
        </div>

        <!-- OTs relacionadas -->
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom d-flex justify-content-between align-items-center px-3 py-2">
                <span><i class="bi bi-tools me-2"></i>Órdenes de Trabajo Relacionadas</span>
                <a href="../ordenes/nueva.php?falla_id=<?= $id ?>" class="btn btn-sm btn-outline-success">+ Nueva OT</a>
            </div>
            <?php if(empty($ots)): ?>
            <div class="text-center py-4 text-muted small">
                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-25"></i>Sin órdenes de trabajo aún
            </div>
            <?php else: ?>
            <div class="table-responsive">
                <table class="table mb-0 small">
                    <thead class="table-light">
                        <tr><th>Código</th><th>Título</th><th>Prioridad</th><th>Estado</th><th>Asignado</th><th></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach($ots as $ot): ?>
                    <tr>
                        <td class="font-monospace"><?= h($ot['codigo']) ?></td>
                        <td><?= h(limitar($ot['titulo'], 35)) ?></td>
                        <td><?= badgePrioridad($ot['prioridad']) ?></td>
                        <td><?= badgeEstadoFalla($ot['estado']) ?></td>
                        <td><?= h($ot['asignado'] ?? '—') ?></td>
                        <td><a href="../ordenes/detalle.php?id=<?= $ot['id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Columna lateral -->
    <div class="col-md-4">
        <div class="card-sim p-3 mb-3">
            <h6 class="fw-bold mb-3">Información</h6>
            <dl class="row g-1 mb-0 small">
                <dt class="col-5 text-muted">Reportado por</dt>
                <dd class="col-7"><?= h($f['reportado_nombre'] ?? '—') ?></dd>
                <dt class="col-5 text-muted">Asignado a</dt>
                <dd class="col-7 fw-semibold"><?= h($f['asignado_nombre'] ?? 'Sin asignar') ?></dd>
                <dt class="col-5 text-muted">Detectado</dt>
                <dd class="col-7"><?= fechaHora($f['detectado_en']) ?></dd>
                <?php if($f['resuelto_en']): ?>
                <dt class="col-5 text-muted">Resuelto</dt>
                <dd class="col-7"><?= fechaHora($f['resuelto_en']) ?></dd>
                <?php endif; ?>
                <dt class="col-5 text-muted">Actualizado</dt>
                <dd class="col-7"><?= fechaHora($f['actualizado_en']) ?></dd>
            </dl>
        </div>

        <?php if($f['estado'] === 'RESUELTA' || $f['estado'] === 'CERRADA'): ?>
        <div class="alert alert-success py-2">
            <i class="bi bi-check-circle me-2"></i><strong>Falla resuelta</strong>
            <?php if($f['resuelto_en']): ?><div class="small"><?= fechaHora($f['resuelto_en']) ?></div><?php endif; ?>
        </div>
        <?php endif; ?>

        <?php
        // Calcular tiempo transcurrido y si está vencida
        $horasTranscurridas = (time() - strtotime($f['detectado_en'])) / 3600;
        $limites = ['CRITICA'=>2,'ALTA'=>8,'MEDIA'=>24,'BAJA'=>72];
        $limite = $limites[$f['prioridad']] ?? 72;
        $vencida = in_array($f['estado'],['ABIERTA','EN_PROCESO']) && $horasTranscurridas > $limite;
        ?>
        <?php if($vencida): ?>
        <div class="alert alert-danger py-2">
            <i class="bi bi-clock-history me-2"></i><strong>Tiempo excedido</strong>
            <div class="small">Límite: <?= $limite ?>h — Transcurridas: <?= round($horasTranscurridas) ?>h</div>
        </div>
        <?php elseif(in_array($f['estado'],['ABIERTA','EN_PROCESO'])): ?>
        <div class="card-sim p-3 mb-3">
            <div class="text-muted small mb-1">Tiempo transcurrido</div>
            <div class="fw-bold"><?= round($horasTranscurridas,1) ?>h <span class="text-muted fw-normal small">/ <?= $limite ?>h límite</span></div>
            <div class="progress mt-2" style="height:6px">
                <div class="progress-bar <?= ($horasTranscurridas/$limite)>=0.8?'bg-danger':'bg-primary' ?>"
                     style="width:<?= min(100, round(($horasTranscurridas/$limite)*100)) ?>%"></div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Asignar -->
<div class="modal fade" id="modalAsignar" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Asignar Técnico</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="accion" value="asignar">
                <div class="modal-body">
                    <label class="form-label fw-semibold">Técnico / Responsable</label>
                    <select name="tecnico_id" class="form-select" required>
                        <option value="">— Seleccionar —</option>
                        <?php foreach($tecnicos as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $f['asignado_a_id']==$t['id']?'selected':'' ?>>
                            <?= h($t['nombre']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm">Asignar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
