<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('ordenes.crear', 'kanban.php');

$errors = [];

// Pre-cargar datos desde parámetros GET (desde fallas o equipos)
$equipoPreId = (int)($_GET['equipo_id'] ?? 0);
$fallaPreId  = (int)($_GET['falla_id']  ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    $equipoId   = (int)($_POST['equipo_id'] ?? 0);
    $fallaId    = (int)($_POST['reporte_falla_id'] ?? 0) ?: null;
    $tipo       = $_POST['tipo'] ?? 'CORRECTIVO';
    $prioridad  = $_POST['prioridad'] ?? 'MEDIA';
    $titulo     = trim($_POST['titulo'] ?? '');
    $descripcion= trim($_POST['descripcion'] ?? '');
    $asignadoId = (int)($_POST['asignado_a_id'] ?? 0) ?: null;
    $programado = $_POST['programado_en'] ?? '';
    $horasEst   = (float)($_POST['horas_estimadas'] ?? 0) ?: null;
    $ubicacionId= (int)($_POST['ubicacion_id'] ?? 0) ?: null;

    if (!$equipoId) $errors[] = 'Selecciona un equipo.';
    if (!$titulo)   $errors[] = 'El título es obligatorio.';

    if (empty($errors)) {
        // Generar código OT-XXXX
        $ultimo = db()->query("SELECT MAX(CAST(SUBSTRING(codigo, 4) AS UNSIGNED)) FROM ordenes_trabajo WHERE codigo LIKE 'OT-%'")->fetchColumn();
        $codigo = 'OT-' . str_pad(($ultimo ?? 0) + 1, 4, '0', STR_PAD_LEFT);

        db()->prepare("
            INSERT INTO ordenes_trabajo
            (codigo, equipo_id, reporte_falla_id, tipo, prioridad, titulo, descripcion,
             asignado_a_id, creado_por_id, ubicacion_id, programado_en, horas_estimadas, estado, sincronizado)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,'PENDIENTE',1)
        ")->execute([
            $codigo, $equipoId, $fallaId, $tipo, $prioridad, $titulo, $descripcion ?: null,
            $asignadoId, $_SESSION['usuario_id'], $ubicacionId,
            $programado ? date('Y-m-d H:i:s', strtotime($programado)) : null,
            $horasEst
        ]);

        $otId = db()->lastInsertId();

        // Si viene de una falla, actualizar su estado a EN_PROCESO
        if ($fallaId) {
            db()->prepare("UPDATE reportes_fallas SET estado='EN_PROCESO', actualizado_en=NOW() WHERE id=? AND estado='ABIERTA'")
               ->execute([$fallaId]);
        }

        flash('success', "Orden {$codigo} creada correctamente.");
        header('Location: kanban.php');
        exit;
    }
}

$equipos   = db()->query("SELECT id, nombre, codigo_interno FROM equipos WHERE estado != 'BAJA' ORDER BY nombre")->fetchAll();
$tecnicos  = db()->query("SELECT u.id, u.nombre FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE r.nombre IN ('Mecanico','Supervisor','Admin') AND u.activo=1 ORDER BY u.nombre")->fetchAll();
$ubicaciones = db()->query("SELECT id, nombre FROM ubicaciones WHERE activo=1 ORDER BY nombre")->fetchAll();
$fallas    = $equipoPreId
    ? db()->prepare("SELECT id, codigo, titulo FROM reportes_fallas WHERE equipo_id=? AND estado IN ('ABIERTA','EN_PROCESO') ORDER BY detectado_en DESC")->execute([$equipoPreId]) && false
    : [];

// Si hay fallaPreId, cargar su equipo
if ($fallaPreId && !$equipoPreId) {
    $fRow = db()->prepare("SELECT equipo_id FROM reportes_fallas WHERE id=?");
    $fRow->execute([$fallaPreId]);
    $fRow = $fRow->fetch();
    if ($fRow) $equipoPreId = $fRow['equipo_id'];
}

$pageTitle = 'Nueva Orden de Trabajo';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="row justify-content-center">
<div class="col-lg-8">

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="kanban.php" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Volver al Kanban
    </a>
</div>

<div class="card-sim p-4">
    <h5 class="fw-bold mb-4"><i class="bi bi-tools me-2 text-primary"></i>Nueva Orden de Trabajo</h5>

    <?php if($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form method="POST">
        <?= csrfField() ?>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Tipo de OT <span class="text-danger">*</span></label>
                <select name="tipo" class="form-select">
                    <?php foreach(['CORRECTIVO'=>'🔧 Correctivo','PREVENTIVO'=>'📅 Preventivo','PREDICTIVO'=>'🔍 Predictivo','MEJORA'=>'⬆️ Mejora'] as $val=>$lbl): ?>
                    <option value="<?= $val ?>" <?= ($_POST['tipo']??'CORRECTIVO')===$val?'selected':'' ?>><?= $lbl ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Prioridad <span class="text-danger">*</span></label>
                <select name="prioridad" class="form-select">
                    <option value="CRITICA" <?= ($_POST['prioridad']??'')==='CRITICA'?'selected':'' ?>>🔴 CRÍTICA</option>
                    <option value="ALTA"    <?= ($_POST['prioridad']??'')==='ALTA'?'selected':'' ?>>🟠 ALTA</option>
                    <option value="MEDIA"   <?= ($_POST['prioridad']??'MEDIA')==='MEDIA'?'selected':'' ?>>🟡 MEDIA</option>
                    <option value="BAJA"    <?= ($_POST['prioridad']??'')==='BAJA'?'selected':'' ?>>🟢 BAJA</option>
                </select>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Equipo <span class="text-danger">*</span></label>
            <select name="equipo_id" class="form-select" required id="selectEquipo"
                    onchange="cargarFallas(this.value)">
                <option value="">— Seleccionar equipo —</option>
                <?php foreach($equipos as $eq): ?>
                <option value="<?= $eq['id'] ?>"
                    <?= (($_POST['equipo_id']??$equipoPreId)==$eq['id'])?'selected':'' ?>>
                    <?= h($eq['codigo_interno']) ?> — <?= h($eq['nombre']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Falla Relacionada (opcional)</label>
            <select name="reporte_falla_id" class="form-select" id="selectFalla">
                <option value="">— Sin falla relacionada —</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Título <span class="text-danger">*</span></label>
            <input type="text" name="titulo" class="form-control" required maxlength="255"
                   value="<?= h($_POST['titulo'] ?? '') ?>"
                   placeholder="Ej: Cambio de aceite y filtros">
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Descripción</label>
            <textarea name="descripcion" class="form-control" rows="4"
                      placeholder="Detalle las tareas a realizar..."><?= h($_POST['descripcion'] ?? '') ?></textarea>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Asignar a Técnico</label>
                <select name="asignado_a_id" class="form-select">
                    <option value="">— Sin asignar —</option>
                    <?php foreach($tecnicos as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= ($_POST['asignado_a_id']??'')==$t['id']?'selected':'' ?>>
                        <?= h($t['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Ubicación</label>
                <select name="ubicacion_id" class="form-select">
                    <option value="">— Seleccionar —</option>
                    <?php foreach($ubicaciones as $ub): ?>
                    <option value="<?= $ub['id'] ?>" <?= ($_POST['ubicacion_id']??'')==$ub['id']?'selected':'' ?>>
                        <?= h($ub['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Fecha Programada</label>
                <input type="datetime-local" name="programado_en" class="form-control"
                       value="<?= h($_POST['programado_en'] ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Horas Estimadas</label>
                <input type="number" name="horas_estimadas" class="form-control" step="0.5" min="0"
                       value="<?= h($_POST['horas_estimadas'] ?? '') ?>">
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-plus-circle me-1"></i>Crear Orden de Trabajo
            </button>
            <a href="kanban.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>
</div>
</div>

<?php
$extraJs = <<<JS
<script>
const fallaPreId = <?= $fallaPreId ?>;

async function cargarFallas(equipoId) {
    const sel = document.getElementById('selectFalla');
    sel.innerHTML = '<option value="">— Sin falla relacionada —</option>';
    if (!equipoId) return;
    const res = await fetch(`../api/fallas_por_equipo.php?equipo_id=${equipoId}`);
    const data = await res.json();
    data.forEach(f => {
        const opt = new Option(`${f.codigo} — ${f.titulo}`, f.id, f.id == fallaPreId, f.id == fallaPreId);
        sel.add(opt);
    });
}

// Cargar si hay equipo preseleccionado
const eqSel = document.getElementById('selectEquipo');
if (eqSel.value) cargarFallas(eqSel.value);
</script>
JS;
include __DIR__ . '/../includes/footer.php';
?>
