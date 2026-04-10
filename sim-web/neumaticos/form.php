<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('neumaticos.editar', 'index.php');

$id     = (int)($_GET['id'] ?? 0);
$editar = $id > 0;
$errors = [];
$n      = [];

if ($editar) {
    $stmt = db()->prepare("SELECT * FROM neumaticos WHERE id=?");
    $stmt->execute([$id]);
    $n = $stmt->fetch();
    if (!$n) { flash('danger','Neumático no encontrado.'); header('Location: index.php'); exit; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    $data = [
        'numero_serie'  => trim($_POST['numero_serie']  ?? ''),
        'marca'         => trim($_POST['marca']         ?? '') ?: null,
        'modelo'        => trim($_POST['modelo']        ?? '') ?: null,
        'tamaño'        => trim($_POST['tamano']        ?? '') ?: null,
        'dot'           => trim($_POST['dot']           ?? '') ?: null,
        'fecha_compra'  => $_POST['fecha_compra']       ?: null,
        'costo_compra'  => $_POST['costo_compra'] !== '' ? (float)$_POST['costo_compra']  : null,
        'estado'        => $_POST['estado']             ?? 'DISPONIBLE',
        'observaciones' => trim($_POST['observaciones'] ?? '') ?: null,
    ];

    if (!$data['numero_serie']) $errors[] = 'El número de serie es obligatorio.';

    // Verificar unicidad de serie
    if (!$errors) {
        $chk = db()->prepare("SELECT id FROM neumaticos WHERE numero_serie=? AND id!=?");
        $chk->execute([$data['numero_serie'], $id]);
        if ($chk->fetch()) $errors[] = 'Ya existe un neumático con ese número de serie.';
    }

    if (empty($errors)) {
        if ($editar) {
            $set  = implode(',', array_map(function ($k) {
                return "$k=?";
            }, array_keys($data)));
            $vals = array_values($data); $vals[] = $id;
            db()->prepare("UPDATE neumaticos SET $set, actualizado_en=NOW() WHERE id=?")->execute($vals);
            flash('success', 'Neumático actualizado.');
        } else {
            $cols = implode(',', array_keys($data));
            $phs  = implode(',', array_fill(0, count($data), '?'));
            db()->prepare("INSERT INTO neumaticos ($cols, creado_en, actualizado_en) VALUES ($phs, NOW(), NOW())")->execute(array_values($data));
            flash('success', 'Neumático registrado correctamente.');
        }
        header('Location: index.php'); exit;
    }
    $n = array_merge($n, $data);
}

// Historial de asignaciones si editamos
$historial = [];
if ($editar) {
    $stmt = db()->prepare("
        SELECT a.*, e.nombre AS equipo_nombre, e.codigo_interno
        FROM asignaciones_neumaticos a
        LEFT JOIN equipos e ON e.id = a.equipo_id
        WHERE a.neumatico_id = ?
        ORDER BY a.instalado_en DESC
    ");
    $stmt->execute([$id]);
    $historial = $stmt->fetchAll();
}

$pageTitle = $editar ? 'Editar Neumático' : 'Nuevo Neumático';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="row justify-content-center">
<div class="col-lg-8">

<a href="index.php" class="btn btn-sm btn-outline-secondary mb-3">
    <i class="bi bi-arrow-left me-1"></i>Volver
</a>

<div class="card-sim p-4 mb-3">
    <h5 class="fw-bold mb-4">
        <i class="bi bi-circle me-2 text-primary"></i>
        <?= $editar ? 'Editar Neumático' : 'Registrar Neumático' ?>
    </h5>

    <?php if($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form method="POST">
        <?= csrfField() ?>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Número de Serie <span class="text-danger">*</span></label>
                <input type="text" name="numero_serie" class="form-control" required
                       value="<?= h($n['numero_serie'] ?? '') ?>" placeholder="Ej: DOT1234ABC5678">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Marca</label>
                <input type="text" name="marca" class="form-control"
                       value="<?= h($n['marca'] ?? '') ?>" placeholder="Ej: Michelin">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Modelo</label>
                <input type="text" name="modelo" class="form-control"
                       value="<?= h($n['modelo'] ?? '') ?>" placeholder="Ej: XHA2">
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label fw-semibold">Medida</label>
                <input type="text" name="tamano" class="form-control"
                       value="<?= h($n['tamaño'] ?? '') ?>" placeholder="Ej: 27.00R49">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">DOT</label>
                <input type="text" name="dot" class="form-control"
                       value="<?= h($n['dot'] ?? '') ?>" placeholder="Ej: 2423">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Fecha de Compra</label>
                <input type="date" name="fecha_compra" class="form-control"
                       value="<?= h($n['fecha_compra'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Costo de Compra</label>
                <div class="input-group">
                    <span class="input-group-text">$</span>
                    <input type="number" name="costo_compra" class="form-control" step="0.01" min="0"
                           value="<?= h($n['costo_compra'] ?? '') ?>">
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Estado</label>
                <select name="estado" class="form-select">
                    <?php foreach(['DISPONIBLE','MONTADO','REENCAUCHE','DESECHADO'] as $est): ?>
                    <option value="<?= $est ?>" <?= ($n['estado']??'DISPONIBLE')===$est?'selected':'' ?>><?= $est ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold">Observaciones</label>
                <textarea name="observaciones" class="form-control" rows="2"><?= h($n['observaciones'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i><?= $editar ? 'Guardar Cambios' : 'Registrar Neumático' ?>
            </button>
            <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>

<?php if($editar && !empty($historial)): ?>
<!-- Historial de asignaciones -->
<div class="card-sim">
    <div class="card-header bg-white fw-semibold border-bottom px-3 py-2">
        <i class="bi bi-clock-history me-2"></i>Historial de Asignaciones
    </div>
    <div class="table-responsive">
        <table class="table small mb-0">
            <thead class="table-light">
                <tr><th>Equipo</th><th>Posición</th><th>Instalado</th><th>H. Instalación</th><th>Removido</th><th>H. Remoción</th></tr>
            </thead>
            <tbody>
            <?php foreach($historial as $h): ?>
            <tr>
                <td>
                    <div class="fw-semibold"><?= h($h['codigo_interno'] ?? '—') ?></div>
                    <div class="text-muted"><?= h($h['equipo_nombre'] ?? '') ?></div>
                </td>
                <td><?= h($h['posicion'] ?? '—') ?></td>
                <td><?= $h['instalado_en'] ? fechaCorta($h['instalado_en']) : '—' ?></td>
                <td><?= $h['horometro_instalacion'] ? numero($h['horometro_instalacion'],0).'h' : '—' ?></td>
                <td>
                    <?php if($h['removido_en']): ?>
                    <?= fechaCorta($h['removido_en']) ?>
                    <?php else: ?>
                    <span class="badge bg-primary">Actual</span>
                    <?php endif; ?>
                </td>
                <td><?= $h['horometro_remocion'] ? numero($h['horometro_remocion'],0).'h' : '—' ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
