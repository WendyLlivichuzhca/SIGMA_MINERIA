<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('configuracion.ver', '../dashboard.php');

$pageTitle = 'Configuración del Sistema';

// ─── POST ─────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    $accion = $_POST['accion'] ?? '';

    // ── Categorías de Equipos ──────────────────────────────────────────────────
    if ($accion === 'nueva_categoria') {
        $nombre = trim($_POST['cat_nombre'] ?? '');
        if ($nombre) {
            db()->prepare("INSERT INTO categorias_equipos (nombre) VALUES (?)")->execute([$nombre]);
            flash('success', "Categoría '{$nombre}' creada.");
        } else {
            flash('danger', 'El nombre de la categoría es obligatorio.');
        }
    }

    if ($accion === 'editar_categoria') {
        $cid    = (int)($_POST['cat_id'] ?? 0);
        $nombre = trim($_POST['cat_nombre'] ?? '');
        if ($cid && $nombre) {
            db()->prepare("UPDATE categorias_equipos SET nombre=? WHERE id=?")->execute([$nombre, $cid]);
            flash('success', 'Categoría actualizada.');
        }
    }

    if ($accion === 'eliminar_categoria') {
        $cid = (int)($_POST['cat_id'] ?? 0);
        // Verificar que no tenga equipos
        $uso = db()->prepare("SELECT COUNT(*) FROM equipos WHERE categoria_id=?");
        $uso->execute([$cid]);
        if ($uso->fetchColumn() > 0) {
            flash('danger', 'No se puede eliminar: hay equipos asignados a esta categoría.');
        } else {
            db()->prepare("DELETE FROM categorias_equipos WHERE id=?")->execute([$cid]);
            flash('success', 'Categoría eliminada.');
        }
    }

    // ── Ubicaciones ───────────────────────────────────────────────────────────
    if ($accion === 'nueva_ubicacion') {
        $data = [
            'nombre'      => trim($_POST['ub_nombre'] ?? ''),
            'codigo'      => trim($_POST['ub_codigo'] ?? '') ?: null,
            'tipo'        => $_POST['ub_tipo'] ?? 'FRENTE',
            'descripcion' => trim($_POST['ub_descripcion'] ?? '') ?: null,
            'activo'      => 1,
        ];
        if ($data['nombre']) {
            $cols = implode(',', array_keys($data));
            $phs  = implode(',', array_fill(0, count($data), '?'));
            db()->prepare("INSERT INTO ubicaciones ($cols) VALUES ($phs)")->execute(array_values($data));
            flash('success', "Ubicación '{$data['nombre']}' creada.");
        } else {
            flash('danger', 'El nombre de la ubicación es obligatorio.');
        }
    }

    if ($accion === 'toggle_ubicacion') {
        $uid    = (int)($_POST['ub_id'] ?? 0);
        $activo = (int)($_POST['activo'] ?? 0);
        db()->prepare("UPDATE ubicaciones SET activo=? WHERE id=?")->execute([$activo, $uid]);
        flash('success', $activo ? 'Ubicación activada.' : 'Ubicación desactivada.');
    }

    // ── Bodegas ───────────────────────────────────────────────────────────────
    if ($accion === 'nueva_bodega') {
        $data = [
            'nombre'       => trim($_POST['bd_nombre'] ?? ''),
            'codigo'       => trim($_POST['bd_codigo'] ?? '') ?: null,
            'ubicacion_id' => (int)($_POST['bd_ubicacion_id'] ?? 0) ?: null,
            'activo'       => 1,
        ];
        if ($data['nombre']) {
            $cols = implode(',', array_keys($data));
            $phs  = implode(',', array_fill(0, count($data), '?'));
            db()->prepare("INSERT INTO bodegas ($cols) VALUES ($phs)")->execute(array_values($data));
            flash('success', "Bodega '{$data['nombre']}' creada.");
        } else {
            flash('danger', 'El nombre de la bodega es obligatorio.');
        }
    }

    if ($accion === 'toggle_bodega') {
        $bid    = (int)($_POST['bd_id'] ?? 0);
        $activo = (int)($_POST['activo'] ?? 0);
        db()->prepare("UPDATE bodegas SET activo=? WHERE id=?")->execute([$activo, $bid]);
        flash('success', $activo ? 'Bodega activada.' : 'Bodega desactivada.');
    }

    header('Location: index.php'); exit;
}

// ── Cargar datos ──────────────────────────────────────────────────────────────
$categorias = db()->query("
    SELECT c.*, (SELECT COUNT(*) FROM equipos e WHERE e.categoria_id=c.id) AS total_equipos
    FROM categorias_equipos c ORDER BY c.nombre
")->fetchAll();

$ubicaciones = db()->query("SELECT * FROM ubicaciones ORDER BY activo DESC, nombre")->fetchAll();

$bodegas = db()->query("
    SELECT b.*, u.nombre AS ubicacion_nombre
    FROM bodegas b
    LEFT JOIN ubicaciones u ON u.id = b.ubicacion_id
    ORDER BY b.activo DESC, b.nombre
")->fetchAll();

// Estadísticas generales del sistema
$stats = [];
foreach(['equipos','usuarios','repuestos','reportes_fallas','ordenes_trabajo','planes_mantenimiento','neumaticos'] as $tabla) {
    try {
        $stats[$tabla] = (int)db()->query("SELECT COUNT(*) FROM $tabla")->fetchColumn();
    } catch (\Throwable $e) {
        $stats[$tabla] = 0;
    }
}

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<!-- Resumen del sistema -->
<div class="row g-2 mb-4">
    <?php
    $sCards = [
        ['label'=>'Equipos',           'val'=>$stats['equipos'],               'icon'=>'truck',              'color'=>'primary'],
        ['label'=>'Usuarios',          'val'=>$stats['usuarios'],              'icon'=>'people',             'color'=>'dark'],
        ['label'=>'Repuestos',         'val'=>$stats['repuestos'],             'icon'=>'boxes',              'color'=>'secondary'],
        ['label'=>'Fallas registradas','val'=>$stats['reportes_fallas'],       'icon'=>'exclamation-triangle','color'=>'danger'],
        ['label'=>'Órdenes de Trabajo','val'=>$stats['ordenes_trabajo'],       'icon'=>'tools',              'color'=>'info'],
        ['label'=>'Planes Preventivos','val'=>$stats['planes_mantenimiento'],  'icon'=>'calendar-check',     'color'=>'success'],
    ];
    foreach($sCards as $sc):
    ?>
    <div class="col-6 col-md-2">
        <div class="kpi-card text-center">
            <i class="bi bi-<?= $sc['icon'] ?> text-<?= $sc['color'] ?> fs-4 mb-1 d-block"></i>
            <div class="fw-bold fs-5"><?= $sc['val'] ?></div>
            <div class="text-muted" style="font-size:.72rem"><?= $sc['label'] ?></div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">

    <!-- ─── Categorías de Equipos ─────────────────────────────────────────── -->
    <div class="col-md-4">
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom px-3 py-2 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-tag me-2 text-primary"></i>Categorías de Equipos</span>
                <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalCategoria">
                    <i class="bi bi-plus"></i>
                </button>
            </div>
            <div class="table-responsive">
                <table class="table small mb-0">
                    <thead class="table-light"><tr><th>Nombre</th><th class="text-end">Equipos</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach($categorias as $cat): ?>
                    <tr>
                        <td class="fw-semibold"><?= h($cat['nombre']) ?></td>
                        <td class="text-end"><?= $cat['total_equipos'] ?></td>
                        <td>
                            <button class="btn btn-sm btn-outline-secondary"
                                    onclick="editarCategoria(<?= $cat['id'] ?>, '<?= addslashes($cat['nombre']) ?>')">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <?php if($cat['total_equipos'] == 0): ?>
                            <form method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar esta categoría?')">
                                <?= csrfField() ?>
                                <input type="hidden" name="accion" value="eliminar_categoria">
                                <input type="hidden" name="cat_id" value="<?= $cat['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($categorias)): ?>
                    <tr><td colspan="3" class="text-center py-3 text-muted">Sin categorías</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ─── Ubicaciones ──────────────────────────────────────────────────── -->
    <div class="col-md-4">
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom px-3 py-2 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-geo-alt me-2 text-success"></i>Ubicaciones / Frentes</span>
                <button class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#modalUbicacion">
                    <i class="bi bi-plus"></i>
                </button>
            </div>
            <div class="table-responsive">
                <table class="table small mb-0">
                    <thead class="table-light"><tr><th>Nombre</th><th>Tipo</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach($ubicaciones as $ub): ?>
                    <?php
                    $tipoColor = ['PLANTA'=>'primary','FRENTE'=>'warning','TALLER'=>'info','BODEGA'=>'secondary','OFICINA'=>'dark'];
                    $tc = $tipoColor[$ub['tipo']] ?? 'secondary';
                    ?>
                    <tr class="<?= !$ub['activo']?'table-secondary':'' ?>">
                        <td>
                            <div class="fw-semibold"><?= h($ub['nombre']) ?></div>
                            <?php if($ub['codigo']): ?><div class="text-muted font-monospace"><?= h($ub['codigo']) ?></div><?php endif; ?>
                        </td>
                        <td><span class="badge bg-<?= $tc ?>"><?= $ub['tipo'] ?></span></td>
                        <td><span class="badge bg-<?= $ub['activo']?'success':'secondary' ?>"><?= $ub['activo']?'Activo':'Inactivo' ?></span></td>
                        <td>
                            <form method="POST" class="d-inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="accion" value="toggle_ubicacion">
                                <input type="hidden" name="ub_id" value="<?= $ub['id'] ?>">
                                <input type="hidden" name="activo" value="<?= $ub['activo']?0:1 ?>">
                                <button type="submit" class="btn btn-sm btn-outline-<?= $ub['activo']?'warning':'success' ?>">
                                    <i class="bi bi-<?= $ub['activo']?'pause':'play' ?>"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($ubicaciones)): ?>
                    <tr><td colspan="4" class="text-center py-3 text-muted">Sin ubicaciones</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ─── Bodegas ──────────────────────────────────────────────────────── -->
    <div class="col-md-4">
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom px-3 py-2 d-flex justify-content-between align-items-center">
                <span><i class="bi bi-building me-2 text-warning"></i>Bodegas</span>
                <button class="btn btn-sm btn-outline-warning" data-bs-toggle="modal" data-bs-target="#modalBodega">
                    <i class="bi bi-plus"></i>
                </button>
            </div>
            <div class="table-responsive">
                <table class="table small mb-0">
                    <thead class="table-light"><tr><th>Nombre</th><th>Ubicación</th><th>Estado</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach($bodegas as $bd): ?>
                    <tr class="<?= !$bd['activo']?'table-secondary':'' ?>">
                        <td>
                            <div class="fw-semibold"><?= h($bd['nombre']) ?></div>
                            <?php if($bd['codigo']): ?><div class="text-muted font-monospace"><?= h($bd['codigo']) ?></div><?php endif; ?>
                        </td>
                        <td><?= h($bd['ubicacion_nombre'] ?? '—') ?></td>
                        <td><span class="badge bg-<?= $bd['activo']?'success':'secondary' ?>"><?= $bd['activo']?'Activa':'Inactiva' ?></span></td>
                        <td>
                            <form method="POST" class="d-inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="accion" value="toggle_bodega">
                                <input type="hidden" name="bd_id" value="<?= $bd['id'] ?>">
                                <input type="hidden" name="activo" value="<?= $bd['activo']?0:1 ?>">
                                <button type="submit" class="btn btn-sm btn-outline-<?= $bd['activo']?'warning':'success' ?>">
                                    <i class="bi bi-<?= $bd['activo']?'pause':'play' ?>"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($bodegas)): ?>
                    <tr><td colspan="4" class="text-center py-3 text-muted">Sin bodegas</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- ─── Modales ──────────────────────────────────────────────────────────────── -->

<!-- Modal Nueva/Editar Categoría -->
<div class="modal fade" id="modalCategoria" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="tituloCategoria">Nueva Categoría</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="formCategoria">
                <?= csrfField() ?>
                <input type="hidden" name="accion" id="accionCategoria" value="nueva_categoria">
                <input type="hidden" name="cat_id" id="catId" value="0">
                <div class="modal-body">
                    <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                    <input type="text" name="cat_nombre" id="catNombre" class="form-control form-control-sm" required
                           placeholder="Ej: Maquinaria Pesada">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Nueva Ubicación -->
<div class="modal fade" id="modalUbicacion" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Nueva Ubicación</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="accion" value="nueva_ubicacion">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-8">
                            <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                            <input type="text" name="ub_nombre" class="form-control form-control-sm" required
                                   placeholder="Ej: Frente Norte">
                        </div>
                        <div class="col-4">
                            <label class="form-label fw-semibold">Código</label>
                            <input type="text" name="ub_codigo" class="form-control form-control-sm"
                                   placeholder="Ej: FNT-01">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Tipo</label>
                            <select name="ub_tipo" class="form-select form-select-sm">
                                <?php foreach(['PLANTA','FRENTE','TALLER','BODEGA','OFICINA'] as $t): ?>
                                <option value="<?= $t ?>"><?= $t ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Descripción</label>
                            <textarea name="ub_descripcion" class="form-control form-control-sm" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success btn-sm">Crear Ubicación</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Nueva Bodega -->
<div class="modal fade" id="modalBodega" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Nueva Bodega</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="accion" value="nueva_bodega">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-8">
                            <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                            <input type="text" name="bd_nombre" class="form-control form-control-sm" required
                                   placeholder="Ej: Bodega Norte">
                        </div>
                        <div class="col-4">
                            <label class="form-label fw-semibold">Código</label>
                            <input type="text" name="bd_codigo" class="form-control form-control-sm"
                                   placeholder="Ej: BDG-02">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Ubicación</label>
                            <select name="bd_ubicacion_id" class="form-select form-select-sm">
                                <option value="">— Sin ubicación —</option>
                                <?php foreach($ubicaciones as $ub): ?>
                                <?php if($ub['activo']): ?>
                                <option value="<?= $ub['id'] ?>"><?= h($ub['nombre']) ?></option>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning btn-sm text-dark">Crear Bodega</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraJs = <<<JS
<script>
function editarCategoria(id, nombre) {
    document.getElementById('accionCategoria').value = 'editar_categoria';
    document.getElementById('catId').value = id;
    document.getElementById('catNombre').value = nombre;
    document.getElementById('tituloCategoria').textContent = 'Editar Categoría';
    new bootstrap.Modal(document.getElementById('modalCategoria')).show();
}
document.getElementById('modalCategoria').addEventListener('hidden.bs.modal', function() {
    document.getElementById('accionCategoria').value = 'nueva_categoria';
    document.getElementById('catId').value = '0';
    document.getElementById('catNombre').value = '';
    document.getElementById('tituloCategoria').textContent = 'Nueva Categoría';
});
</script>
JS;
include __DIR__ . '/../includes/footer.php';
?>
