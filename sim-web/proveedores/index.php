<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('proveedores.ver', '../dashboard.php');

$pageTitle = 'Proveedores';
$errors = [];

// ─── Manejar POST ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    if (!puede('proveedores.gestionar')) {
        flash('danger', 'No tienes permiso para gestionar proveedores.');
        header('Location: index.php');
        exit;
    }
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'guardar') {
        $id   = (int)($_POST['proveedor_id'] ?? 0);
        $data = [
            'nombre'          => trim($_POST['nombre'] ?? ''),
            'ruc'             => trim($_POST['ruc'] ?? '') ?: null,
            'nombre_contacto' => trim($_POST['nombre_contacto'] ?? '') ?: null,
            'telefono'        => trim($_POST['telefono'] ?? '') ?: null,
            'email'           => trim($_POST['email'] ?? '') ?: null,
            'direccion'       => trim($_POST['direccion'] ?? '') ?: null,
            'categoria'       => trim($_POST['categoria'] ?? '') ?: null,
            'calificacion'    => (int)($_POST['calificacion'] ?? 0) ?: null,
            'activo'          => isset($_POST['activo']) ? 1 : 0,
            'notas'           => trim($_POST['notas'] ?? '') ?: null,
        ];

        if (!$data['nombre']) {
            flash('danger', 'El nombre del proveedor es obligatorio.');
        } else {
            if ($id) {
                $set = implode(',', array_map(function ($k) {
                    return "$k=?";
                }, array_keys($data)));
                $vals = array_values($data); $vals[] = $id;
                db()->prepare("UPDATE proveedores SET $set, actualizado_en=NOW() WHERE id=?")->execute($vals);
                flash('success', 'Proveedor actualizado.');
            } else {
                $cols = implode(',', array_keys($data));
                $phs  = implode(',', array_fill(0, count($data), '?'));
                db()->prepare("INSERT INTO proveedores ($cols, creado_en, actualizado_en) VALUES ($phs, NOW(), NOW())")->execute(array_values($data));
                flash('success', 'Proveedor registrado.');
            }
        }
        header('Location: index.php'); exit;
    }

    if ($accion === 'toggle_activo') {
        $pId    = (int)($_POST['proveedor_id'] ?? 0);
        $activo = (int)($_POST['activo'] ?? 0);
        db()->prepare("UPDATE proveedores SET activo=? WHERE id=?")->execute([$activo, $pId]);
        flash('success', $activo ? 'Proveedor activado.' : 'Proveedor desactivado.');
        header('Location: index.php'); exit;
    }
    header('Location: index.php'); exit;
}

$buscar = trim($_GET['buscar'] ?? '');
$where  = ["1=1"];
$params = [];
if ($buscar) { $where[] = "(p.nombre LIKE ? OR p.ruc LIKE ? OR p.categoria LIKE ?)"; $params = array_merge($params, ["%$buscar%","%$buscar%","%$buscar%"]); }

$proveedores = db()->prepare("
    SELECT p.*,
           (SELECT COUNT(*) FROM repuestos r WHERE r.proveedor_id = p.id) AS total_repuestos,
           (SELECT COUNT(*) FROM ordenes_compra oc WHERE oc.proveedor_id = p.id) AS total_oc
    FROM proveedores p WHERE " . implode(' AND ', $where) . " ORDER BY p.activo DESC, p.nombre
");
$proveedores->execute($params);
$provData = $proveedores->fetchAll();

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
    <form method="GET" class="d-flex gap-2">
        <input type="text" name="buscar" class="form-control form-control-sm" style="width:220px"
               placeholder="Buscar proveedor, RUC..." value="<?= h($buscar) ?>">
        <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Limpiar</a>
    </form>
    <?php if (puede('proveedores.gestionar')): ?>
    <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modalProveedor" onclick="limpiarForm()">
        <i class="bi bi-plus-circle me-1"></i>Nuevo Proveedor
    </button>
    <?php endif; ?>
</div>

<div class="card-sim">
    <div class="table-responsive">
        <table class="table mb-0 small">
            <thead class="table-light">
                <tr><th>Nombre</th><th>RUC</th><th>Contacto</th><th>Teléfono</th><th>Categoría</th><th>Calif.</th><th>Repuestos</th><th>Estado</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach($provData as $p): ?>
            <tr class="<?= !$p['activo']?'table-secondary':'' ?>">
                <td class="fw-semibold"><?= h($p['nombre']) ?></td>
                <td class="font-monospace"><?= h($p['ruc'] ?? '—') ?></td>
                <td>
                    <div><?= h($p['nombre_contacto'] ?? '—') ?></div>
                    <?php if($p['email']): ?><div class="text-muted"><?= h($p['email']) ?></div><?php endif; ?>
                </td>
                <td><?= h($p['telefono'] ?? '—') ?></td>
                <td><?= h($p['categoria'] ?? '—') ?></td>
                <td>
                    <?php if($p['calificacion']): ?>
                    <?= str_repeat('⭐', (int)$p['calificacion']) ?>
                    <?php else: ?>—<?php endif; ?>
                </td>
                <td class="text-center"><?= $p['total_repuestos'] ?></td>
                <td><span class="badge bg-<?= $p['activo']?'success':'secondary' ?>"><?= $p['activo']?'Activo':'Inactivo' ?></span></td>
                <td>
                    <?php if (puede('proveedores.gestionar')): ?>
                    <button class="btn btn-sm btn-outline-primary" title="Editar"
                            onclick="editarProveedor(<?= htmlspecialchars(json_encode($p), ENT_QUOTES) ?>)">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="accion" value="toggle_activo">
                        <input type="hidden" name="proveedor_id" value="<?= $p['id'] ?>">
                        <input type="hidden" name="activo" value="<?= $p['activo']?0:1 ?>">
                        <button type="submit" class="btn btn-sm btn-outline-<?= $p['activo']?'warning':'success' ?>">
                            <i class="bi bi-<?= $p['activo']?'pause':'play' ?>"></i>
                        </button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($provData)): ?>
            <tr><td colspan="9" class="text-center py-5 text-muted">Sin proveedores registrados</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php if (puede('proveedores.gestionar')): ?>
<!-- Modal -->
<div class="modal fade" id="modalProveedor" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="modalProvTitulo">Nuevo Proveedor</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="formProveedor">
                <?= csrfField() ?>
                <input type="hidden" name="accion" value="guardar">
                <input type="hidden" name="proveedor_id" id="inputProvId" value="0">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                            <input type="text" name="nombre" id="pNombre" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">RUC / NIT</label>
                            <input type="text" name="ruc" id="pRuc" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Categoría</label>
                            <input type="text" name="categoria" id="pCategoria" class="form-control form-control-sm" placeholder="Ej: Repuestos, Lubricantes">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Contacto</label>
                            <input type="text" name="nombre_contacto" id="pContacto" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Teléfono</label>
                            <input type="text" name="telefono" id="pTelefono" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" name="email" id="pEmail" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Dirección</label>
                            <textarea name="direccion" id="pDireccion" class="form-control form-control-sm" rows="2"></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Calificación</label>
                            <select name="calificacion" id="pCalificacion" class="form-select form-select-sm">
                                <option value="">Sin calificar</option>
                                <?php for($i=1;$i<=5;$i++): ?>
                                <option value="<?= $i ?>"><?= str_repeat('⭐',$i) ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="activo" id="pActivo" value="1" checked>
                                <label class="form-check-label" for="pActivo">Proveedor activo</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Notas</label>
                            <textarea name="notas" id="pNotas" class="form-control form-control-sm" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success btn-sm">Guardar</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$extraJs = <<<JS
<script>
function limpiarForm() {
    document.getElementById('inputProvId').value = '0';
    document.getElementById('modalProvTitulo').textContent = 'Nuevo Proveedor';
    document.getElementById('formProveedor').reset();
    document.getElementById('pActivo').checked = true;
}
function editarProveedor(p) {
    document.getElementById('inputProvId').value = p.id;
    document.getElementById('modalProvTitulo').textContent = 'Editar: ' + p.nombre;
    document.getElementById('pNombre').value = p.nombre || '';
    document.getElementById('pRuc').value = p.ruc || '';
    document.getElementById('pCategoria').value = p.categoria || '';
    document.getElementById('pContacto').value = p.nombre_contacto || '';
    document.getElementById('pTelefono').value = p.telefono || '';
    document.getElementById('pEmail').value = p.email || '';
    document.getElementById('pDireccion').value = p.direccion || '';
    document.getElementById('pCalificacion').value = p.calificacion || '';
    document.getElementById('pActivo').checked = p.activo == 1;
    document.getElementById('pNotas').value = p.notas || '';
    new bootstrap.Modal(document.getElementById('modalProveedor')).show();
}
</script>
JS;
include __DIR__ . '/../includes/footer.php';
?>
