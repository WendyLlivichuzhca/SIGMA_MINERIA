<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('fallas.crear', 'index.php');

$pageTitle = 'Reportar Falla';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    $equipoId = (int)($_POST['equipo_id'] ?? 0);
    $ubicacionId = (int)($_POST['ubicacion_id'] ?? 0) ?: null;
    $titulo = trim($_POST['titulo'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $tipoFalla = $_POST['tipo_falla'] ?? '';
    $prioridad = $_POST['prioridad'] ?? '';
    $impacto = $_POST['impacto_produccion'] ?? 'NINGUNO';
    $horasInactividad = $_POST['horas_inactividad'] !== '' ? (float)$_POST['horas_inactividad'] : null;
    $detectadoEn = $_POST['detectado_en'] ?? date('Y-m-d\TH:i');

    if (!$equipoId) {
        $errors[] = 'Selecciona un equipo.';
    }
    if (!$titulo) {
        $errors[] = 'El titulo es obligatorio.';
    }
    if (!$descripcion) {
        $errors[] = 'La descripcion es obligatoria.';
    }
    if (!$tipoFalla) {
        $errors[] = 'Selecciona el tipo de falla.';
    }
    if (!$prioridad) {
        $errors[] = 'Selecciona la prioridad.';
    }

    if (empty($errors)) {
        try {
            $fotos = guardarArchivosSubidos('fotos', 'fallas');
            $fotosJson = !empty($fotos) ? json_encode($fotos) : null;

            $ultimo = db()->query("SELECT MAX(CAST(SUBSTRING(codigo, 5) AS UNSIGNED)) FROM reportes_fallas WHERE codigo LIKE 'FAL-%'")->fetchColumn();
            $codigo = 'FAL-' . str_pad(($ultimo ?? 0) + 1, 4, '0', STR_PAD_LEFT);

            $stmt = db()->prepare("
                INSERT INTO reportes_fallas (
                    codigo, equipo_id, reportado_por_id, ubicacion_id, titulo, descripcion,
                    tipo_falla, prioridad, estado, horas_inactividad, impacto_produccion,
                    fotos, detectado_en, sincronizado, creado_en, actualizado_en
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'ABIERTA', ?, ?, ?, ?, 1, NOW(), NOW())
            ");
            $stmt->execute([
                $codigo,
                $equipoId,
                $_SESSION['usuario_id'],
                $ubicacionId,
                $titulo,
                $descripcion,
                $tipoFalla,
                $prioridad,
                $horasInactividad,
                $impacto,
                $fotosJson,
                date('Y-m-d H:i:s', strtotime($detectadoEn)),
            ]);

            $fallaId = (int)db()->lastInsertId();

            if ($impacto === 'TOTAL') {
                db()->prepare("UPDATE equipos SET estado='EN_MANTENIMIENTO' WHERE id=?")->execute([$equipoId]);
            }

            $supervisores = db()->query("SELECT u.id FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE r.nombre IN ('Admin','Supervisor') AND u.activo=1")->fetchAll();
            foreach ($supervisores as $sup) {
                db()->prepare("INSERT INTO notificaciones (usuario_id, tipo, titulo, mensaje, tipo_referencia, referencia_id) VALUES (?,?,?,?,?,?)")
                    ->execute([
                        $sup['id'],
                        'NUEVA_FALLA',
                        "Nueva falla {$prioridad}: {$titulo}",
                        "Equipo ID {$equipoId}" . ($ubicacionId ? " - Ubicacion ID {$ubicacionId}" : ''),
                        'reportes_fallas',
                        $fallaId,
                    ]);
            }

            flash('success', "Falla {$codigo} reportada correctamente.");
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$equipos = db()->query("SELECT id, nombre, codigo_interno FROM equipos WHERE estado != 'BAJA' ORDER BY nombre")->fetchAll();
$ubicaciones = db()->query("SELECT id, nombre FROM ubicaciones ORDER BY nombre")->fetchAll();

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="row justify-content-center">
<div class="col-md-8 col-lg-8">
<div class="card-sim p-4">
    <h5 class="fw-bold mb-4"><i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Reportar Nueva Falla</h5>

    <?php if($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>

        <div class="row g-3 mb-3">
            <div class="col-md-8">
                <label class="form-label fw-semibold">Equipo <span class="text-danger">*</span></label>
                <select name="equipo_id" class="form-select" required>
                    <option value="">- Seleccionar equipo -</option>
                    <?php foreach($equipos as $eq): ?>
                    <option value="<?= $eq['id'] ?>" <?= ($_POST['equipo_id'] ?? '') == $eq['id'] ? 'selected' : '' ?>>
                        <?= h($eq['codigo_interno']) ?> - <?= h($eq['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Ubicacion</label>
                <select name="ubicacion_id" class="form-select">
                    <option value="">- Sin ubicacion -</option>
                    <?php foreach($ubicaciones as $ub): ?>
                    <option value="<?= $ub['id'] ?>" <?= ($_POST['ubicacion_id'] ?? '') == $ub['id'] ? 'selected' : '' ?>><?= h($ub['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Tipo de Falla <span class="text-danger">*</span></label>
                <select name="tipo_falla" class="form-select" required>
                    <option value="">- Seleccionar -</option>
                    <?php foreach(['MECANICA','ELECTRICA','HIDRAULICA','NEUMATICA','ESTRUCTURAL','OTRO'] as $t): ?>
                    <option value="<?= $t ?>" <?= ($_POST['tipo_falla'] ?? '') === $t ? 'selected' : '' ?>><?= h($t) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Prioridad <span class="text-danger">*</span></label>
                <select name="prioridad" class="form-select" required>
                    <option value="">- Seleccionar -</option>
                    <?php foreach(['CRITICA','ALTA','MEDIA','BAJA'] as $p): ?>
                    <option value="<?= $p ?>" <?= ($_POST['prioridad'] ?? '') === $p ? 'selected' : '' ?>><?= h($p) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Detectado en</label>
                <input type="datetime-local" name="detectado_en" class="form-control" value="<?= h($_POST['detectado_en'] ?? date('Y-m-d\TH:i')) ?>">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Titulo de la Falla <span class="text-danger">*</span></label>
            <input type="text" name="titulo" class="form-control" maxlength="200" required placeholder="Ej: Motor principal no enciende" value="<?= h($_POST['titulo'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Descripcion detallada <span class="text-danger">*</span></label>
            <textarea name="descripcion" class="form-control" rows="4" required placeholder="Describe sintomas, cuando ocurrio, condiciones y evidencia observada..."><?= h($_POST['descripcion'] ?? '') ?></textarea>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Impacto Operacional</label>
                <select name="impacto_produccion" class="form-select">
                    <?php foreach(['NINGUNO' => 'Sin impacto','PARCIAL' => 'Operacion parcial','TOTAL' => 'Equipo detenido'] as $val => $label): ?>
                    <option value="<?= $val ?>" <?= ($_POST['impacto_produccion'] ?? 'NINGUNO') === $val ? 'selected' : '' ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Horas de Inactividad</label>
                <input type="number" name="horas_inactividad" class="form-control" step="0.1" min="0" value="<?= h($_POST['horas_inactividad'] ?? '') ?>">
            </div>
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold">Fotos / evidencia</label>
            <input type="file" name="fotos[]" class="form-control" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf" multiple>
            <div class="form-text">Puedes subir imagenes o PDF. Maximo 8 MB por archivo.</div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-danger">
                <i class="bi bi-exclamation-triangle me-1"></i>Reportar Falla
            </button>
            <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
