<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('inventario.movimientos', 'index.php');

$id     = (int)($_GET['id'] ?? 0);
$editar = $id > 0;
$errors = [];
$rep    = [];

if ($editar) {
    $stmt = db()->prepare("SELECT * FROM repuestos WHERE id=?");
    $stmt->execute([$id]);
    $rep = $stmt->fetch();
    if (!$rep) { flash('danger','Repuesto no encontrado.'); header('Location: index.php'); exit; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    $data = [
        'numero_parte'      => trim($_POST['numero_parte'] ?? ''),
        'codigo_barras'     => trim($_POST['codigo_barras'] ?? '') ?: null,
        'nombre'            => trim($_POST['nombre'] ?? ''),
        'categoria'         => trim($_POST['categoria'] ?? '') ?: null,
        'descripcion'       => trim($_POST['descripcion'] ?? '') ?: null,
        'marca'             => trim($_POST['marca'] ?? '') ?: null,
        'proveedor_id'      => (int)($_POST['proveedor_id'] ?? 0) ?: null,
        'unidad_medida'     => $_POST['unidad_medida'] ?? 'UNIDAD',
        'costo_unitario'    => (float)($_POST['costo_unitario'] ?? 0),
        'stock_minimo'      => (float)($_POST['stock_minimo'] ?? 0),
        'stock_maximo'      => (float)($_POST['stock_maximo'] ?? 0),
        'ubicacion_estante' => trim($_POST['ubicacion_estante'] ?? '') ?: null,
        'critico'           => isset($_POST['critico']) ? 1 : 0,
    ];

    if (!$data['numero_parte']) $errors[] = 'El N° de parte es obligatorio.';
    if (!$data['nombre'])       $errors[] = 'El nombre es obligatorio.';

    if (!$errors) {
        $check = db()->prepare("SELECT id FROM repuestos WHERE numero_parte=? AND id != ?");
        $check->execute([$data['numero_parte'], $id]);
        if ($check->fetch()) $errors[] = 'El N° de parte ya existe.';
    }

    if (empty($errors)) {
        if ($editar) {
            $set = implode(',', array_map(function ($k) {
                return "$k=?";
            }, array_keys($data)));
            $vals = array_values($data);
            $vals[] = $id;
            db()->prepare("UPDATE repuestos SET $set, actualizado_en=NOW() WHERE id=?")->execute($vals);
            flash('success', 'Repuesto actualizado.');
            header('Location: detalle.php?id='.$id);
        } else {
            $data['stock_actual'] = 0; // El stock se maneja por movimientos
            $cols = implode(',', array_keys($data));
            $phs  = implode(',', array_fill(0, count($data), '?'));
            db()->prepare("INSERT INTO repuestos ($cols, creado_en, actualizado_en) VALUES ($phs, NOW(), NOW())")->execute(array_values($data));
            $newId = db()->lastInsertId();
            flash('success', 'Repuesto registrado. Registra el stock inicial con un movimiento de Ingreso.');
            header('Location: detalle.php?id='.$newId);
        }
        exit;
    }
    $rep = array_merge($rep, $data);
}

$proveedores = db()->query("SELECT id, nombre FROM proveedores WHERE activo=1 ORDER BY nombre")->fetchAll();

$pageTitle = $editar ? 'Editar Repuesto' : 'Nuevo Repuesto';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="row justify-content-center">
<div class="col-lg-8">
<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= $editar ? 'detalle.php?id='.$id : 'index.php' ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Volver
    </a>
</div>
<div class="card-sim p-4">
    <h5 class="fw-bold mb-4">
        <i class="bi bi-<?= $editar?'pencil-square':'plus-circle' ?> me-2 text-success"></i>
        <?= $editar ? 'Editar Repuesto' : 'Registrar Nuevo Repuesto' ?>
    </h5>

    <?php if($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0"><?php foreach($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>

    <form method="POST">
        <?= csrfField() ?>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label fw-semibold">N° de Parte <span class="text-danger">*</span></label>
                <input type="text" name="numero_parte" class="form-control" required maxlength="100"
                       value="<?= h($rep['numero_parte'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Código de Barras</label>
                <input type="text" name="codigo_barras" class="form-control" maxlength="100"
                       value="<?= h($rep['codigo_barras'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Nombre <span class="text-danger">*</span></label>
                <input type="text" name="nombre" class="form-control" required maxlength="255"
                       value="<?= h($rep['nombre'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Categoría</label>
                <input type="text" name="categoria" class="form-control" maxlength="100"
                       placeholder="Ej: Filtros, Rodamientos..." value="<?= h($rep['categoria'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Marca</label>
                <input type="text" name="marca" class="form-control" maxlength="100"
                       value="<?= h($rep['marca'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Proveedor</label>
                <select name="proveedor_id" class="form-select">
                    <option value="">— Sin proveedor —</option>
                    <?php foreach($proveedores as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= ($rep['proveedor_id']??'')==$p['id']?'selected':'' ?>><?= h($p['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Descripción</label>
                <textarea name="descripcion" class="form-control" rows="2"><?= h($rep['descripcion'] ?? '') ?></textarea>
            </div>
        </div>

        <h6 class="fw-semibold text-muted text-uppercase small mb-3 border-bottom pb-2">Stock y Costos</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label fw-semibold">Unidad de Medida</label>
                <select name="unidad_medida" class="form-select">
                    <?php foreach(['UNIDAD','PAR','JUEGO','LITRO','GALON','METRO','KILO','CAJA'] as $u): ?>
                    <option value="<?= $u ?>" <?= ($rep['unidad_medida']??'UNIDAD')===$u?'selected':'' ?>><?= $u ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Costo Unitario ($)</label>
                <input type="number" name="costo_unitario" class="form-control" step="0.01" min="0"
                       value="<?= h($rep['costo_unitario'] ?? '0') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Stock Mínimo</label>
                <input type="number" name="stock_minimo" class="form-control" step="0.01" min="0"
                       value="<?= h($rep['stock_minimo'] ?? '0') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Stock Máximo</label>
                <input type="number" name="stock_maximo" class="form-control" step="0.01" min="0"
                       value="<?= h($rep['stock_maximo'] ?? '0') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Ubicación / Estante</label>
                <input type="text" name="ubicacion_estante" class="form-control" maxlength="100"
                       placeholder="Ej: Estante A-3, Fila 2" value="<?= h($rep['ubicacion_estante'] ?? '') ?>">
            </div>
            <div class="col-md-4 d-flex align-items-end">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="critico" id="chkCritico" value="1"
                           <?= !empty($rep['critico']) ? 'checked' : '' ?>>
                    <label class="form-check-label fw-semibold" for="chkCritico">
                        Repuesto Crítico <span class="text-muted fw-normal">(requiere stock mínimo siempre)</span>
                    </label>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-save me-1"></i><?= $editar ? 'Guardar Cambios' : 'Registrar Repuesto' ?>
            </button>
            <a href="<?= $editar ? 'detalle.php?id='.$id : 'index.php' ?>" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
