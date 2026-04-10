<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('equipos.editar', 'index.php');

$id     = (int)($_GET['id'] ?? 0);
$editar = $id > 0;
$errors = [];
$equipo = [];

if ($editar) {
    $stmt = db()->prepare("SELECT * FROM equipos WHERE id = ?");
    $stmt->execute([$id]);
    $equipo = $stmt->fetch();
    if (!$equipo) { flash('danger','Equipo no encontrado.'); header('Location: index.php'); exit; }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    $data = [
        'codigo_interno'               => trim($_POST['codigo_interno'] ?? ''),
        'nombre'                       => trim($_POST['nombre'] ?? ''),
        'categoria_id'                 => (int)($_POST['categoria_id'] ?? 0) ?: null,
        'ubicacion_id'                 => (int)($_POST['ubicacion_id'] ?? 0) ?: null,
        'marca'                        => trim($_POST['marca'] ?? '') ?: null,
        'modelo'                       => trim($_POST['modelo'] ?? '') ?: null,
        'anio'                         => trim($_POST['anio'] ?? '') ?: null,
        'numero_serie'                 => trim($_POST['numero_serie'] ?? '') ?: null,
        'serie_motor'                  => trim($_POST['serie_motor'] ?? '') ?: null,
        'estado'                       => $_POST['estado'] ?? 'OPERATIVO',
        'criticidad'                   => $_POST['criticidad'] ?? 'MEDIA',
        'fecha_adquisicion'            => $_POST['fecha_adquisicion'] ?: null,
        'costo_adquisicion'            => (float)($_POST['costo_adquisicion'] ?? 0) ?: null,
        'intervalo_mantenimiento_horas'=> (float)($_POST['intervalo_mantenimiento_horas'] ?? 0) ?: null,
        'intervalo_mantenimiento_km'   => (float)($_POST['intervalo_mantenimiento_km'] ?? 0) ?: null,
        'horometro_actual'             => (float)($_POST['horometro_actual'] ?? 0),
        'odometro_actual'              => (float)($_POST['odometro_actual'] ?? 0),
        'observaciones'                => trim($_POST['observaciones'] ?? '') ?: null,
    ];

    if (!$data['codigo_interno']) $errors[] = 'El código interno es obligatorio.';
    if (!$data['nombre'])         $errors[] = 'El nombre es obligatorio.';

    // Verificar código único
    if (!$errors) {
        $check = db()->prepare("SELECT id FROM equipos WHERE codigo_interno = ? AND id != ?");
        $check->execute([$data['codigo_interno'], $id]);
        if ($check->fetch()) $errors[] = 'El código interno ya existe en otro equipo.';
    }

    if (empty($errors)) {
        if ($editar) {
            $data['actualizado_por_id'] = $_SESSION['usuario_id'];
            $set = implode(',', array_map(function ($k) {
                return "$k=?";
            }, array_keys($data)));
            $vals = array_values($data);
            $vals[] = $id;
            db()->prepare("UPDATE equipos SET $set, actualizado_en=NOW() WHERE id=?")->execute($vals);
            flash('success', 'Equipo actualizado correctamente.');
        } else {
            $data['creado_por_id']    = $_SESSION['usuario_id'];
            $cols = implode(',', array_keys($data));
            $phs  = implode(',', array_fill(0, count($data), '?'));
            db()->prepare("INSERT INTO equipos ($cols, creado_en, actualizado_en) VALUES ($phs, NOW(), NOW())")->execute(array_values($data));
            flash('success', 'Equipo registrado correctamente.');
        }
        header('Location: index.php');
        exit;
    }
    // Mantener datos del form si hay error
    $equipo = array_merge($equipo, $data);
}

$categorias = db()->query("SELECT id, nombre FROM categorias_equipos ORDER BY nombre")->fetchAll();
$ubicaciones = db()->query("SELECT id, nombre FROM ubicaciones WHERE activo=1 ORDER BY nombre")->fetchAll();

$pageTitle = $editar ? 'Editar Equipo' : 'Nuevo Equipo';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="row justify-content-center">
<div class="col-lg-9">

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="<?= $editar ? 'detalle.php?id='.$id : 'index.php' ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Volver
    </a>
</div>

<div class="card-sim p-4">
    <h5 class="fw-bold mb-4">
        <i class="bi bi-<?= $editar?'pencil-square':'plus-circle' ?> me-2 text-primary"></i>
        <?= $editar ? 'Editar Equipo' : 'Registrar Nuevo Equipo' ?>
    </h5>

    <?php if($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form method="POST">
        <?= csrfField() ?>

        <h6 class="fw-semibold text-muted text-uppercase small mb-3 border-bottom pb-2">Identificación</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Código Interno <span class="text-danger">*</span></label>
                <input type="text" name="codigo_interno" class="form-control" required maxlength="50"
                       value="<?= h($equipo['codigo_interno'] ?? '') ?>" placeholder="Ej: EX-001">
            </div>
            <div class="col-md-8">
                <label class="form-label fw-semibold">Nombre del Equipo <span class="text-danger">*</span></label>
                <input type="text" name="nombre" class="form-control" required maxlength="255"
                       value="<?= h($equipo['nombre'] ?? '') ?>" placeholder="Ej: Excavadora Caterpillar 390">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Marca</label>
                <input type="text" name="marca" class="form-control" maxlength="100"
                       value="<?= h($equipo['marca'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Modelo</label>
                <input type="text" name="modelo" class="form-control" maxlength="100"
                       value="<?= h($equipo['modelo'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Año</label>
                <input type="number" name="anio" class="form-control" min="1980" max="<?= date('Y')+1 ?>"
                       value="<?= h($equipo['anio'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">N° de Serie</label>
                <input type="text" name="numero_serie" class="form-control" maxlength="100"
                       value="<?= h($equipo['numero_serie'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Serie Motor</label>
                <input type="text" name="serie_motor" class="form-control" maxlength="100"
                       value="<?= h($equipo['serie_motor'] ?? '') ?>">
            </div>
        </div>

        <h6 class="fw-semibold text-muted text-uppercase small mb-3 border-bottom pb-2">Clasificación y Ubicación</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Categoría</label>
                <select name="categoria_id" class="form-select">
                    <option value="">— Seleccionar —</option>
                    <?php foreach($categorias as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= ($equipo['categoria_id']??'')==$cat['id']?'selected':'' ?>>
                        <?= h($cat['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Ubicación</label>
                <select name="ubicacion_id" class="form-select">
                    <option value="">— Seleccionar —</option>
                    <?php foreach($ubicaciones as $ub): ?>
                    <option value="<?= $ub['id'] ?>" <?= ($equipo['ubicacion_id']??'')==$ub['id']?'selected':'' ?>>
                        <?= h($ub['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Criticidad</label>
                <select name="criticidad" class="form-select">
                    <?php foreach(['BAJA','MEDIA','ALTA','CRITICA'] as $c): ?>
                    <option value="<?= $c ?>" <?= ($equipo['criticidad']??'MEDIA')===$c?'selected':'' ?>><?= $c ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Estado</label>
                <select name="estado" class="form-select">
                    <?php foreach(['OPERATIVO','EN_MANTENIMIENTO','STAND_BY','BAJA'] as $est): ?>
                    <option value="<?= $est ?>" <?= ($equipo['estado']??'OPERATIVO')===$est?'selected':'' ?>><?= str_replace('_',' ',$est) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <h6 class="fw-semibold text-muted text-uppercase small mb-3 border-bottom pb-2">Medidores y Mantenimiento</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label fw-semibold">Horómetro actual (h)</label>
                <input type="number" name="horometro_actual" class="form-control" step="0.1" min="0"
                       value="<?= h($equipo['horometro_actual'] ?? '0') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Odómetro actual (km)</label>
                <input type="number" name="odometro_actual" class="form-control" step="0.1" min="0"
                       value="<?= h($equipo['odometro_actual'] ?? '0') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Intervalo mant. (h)</label>
                <input type="number" name="intervalo_mantenimiento_horas" class="form-control" step="0.5" min="0"
                       value="<?= h($equipo['intervalo_mantenimiento_horas'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Intervalo mant. (km)</label>
                <input type="number" name="intervalo_mantenimiento_km" class="form-control" step="1" min="0"
                       value="<?= h($equipo['intervalo_mantenimiento_km'] ?? '') ?>">
            </div>
        </div>

        <h6 class="fw-semibold text-muted text-uppercase small mb-3 border-bottom pb-2">Adquisición</h6>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Fecha Adquisición</label>
                <input type="date" name="fecha_adquisicion" class="form-control"
                       value="<?= h($equipo['fecha_adquisicion'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Costo Adquisición ($)</label>
                <input type="number" name="costo_adquisicion" class="form-control" step="0.01" min="0"
                       value="<?= h($equipo['costo_adquisicion'] ?? '') ?>">
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold">Observaciones</label>
            <textarea name="observaciones" class="form-control" rows="3"><?= h($equipo['observaciones'] ?? '') ?></textarea>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i><?= $editar ? 'Guardar Cambios' : 'Registrar Equipo' ?>
            </button>
            <a href="<?= $editar ? 'detalle.php?id='.$id : 'index.php' ?>" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
