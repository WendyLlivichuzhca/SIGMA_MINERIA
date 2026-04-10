<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('neumaticos.editar', 'index.php');

$errors = [];
$neumId = (int)($_GET['neumatico_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    $neumatico_id  = (int)($_POST['neumatico_id'] ?? 0);
    $equipo_id     = (int)($_POST['equipo_id']    ?? 0);
    $posicion      = trim($_POST['posicion']      ?? '') ?: null;
    $instalado_en  = $_POST['instalado_en']       ?: date('Y-m-d');
    $horometro_ins = $_POST['horometro_instalacion'] !== '' ? (float)$_POST['horometro_instalacion'] : null;

    if (!$neumatico_id) $errors[] = 'Seleccione un neumático.';
    if (!$equipo_id)    $errors[] = 'Seleccione un equipo.';

    if (empty($errors)) {
        // Verificar que no esté ya montado
        $chk = db()->prepare("SELECT id FROM asignaciones_neumaticos WHERE neumatico_id=? AND removido_en IS NULL");
        $chk->execute([$neumatico_id]);
        if ($chk->fetch()) {
            $errors[] = 'Este neumático ya está montado en un equipo. Desmóntelo primero.';
        }
    }

    if (empty($errors)) {
        db()->prepare("
            INSERT INTO asignaciones_neumaticos (neumatico_id, equipo_id, posicion, instalado_en, horometro_instalacion)
            VALUES (?,?,?,?,?)
        ")->execute([$neumatico_id, $equipo_id, $posicion, $instalado_en, $horometro_ins]);

        db()->prepare("UPDATE neumaticos SET estado='MONTADO' WHERE id=?")->execute([$neumatico_id]);

        flash('success', 'Neumático montado correctamente.');
        header('Location: index.php'); exit;
    }
}

// Datos para selects
$disponibles = db()->query("
    SELECT id, numero_serie, marca, modelo, tamaño
    FROM neumaticos WHERE estado='DISPONIBLE' ORDER BY marca, numero_serie
")->fetchAll();

$equipos = db()->query("SELECT id, nombre, codigo_interno FROM equipos WHERE estado!='BAJA' ORDER BY nombre")->fetchAll();

$pageTitle = 'Montar Neumático';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="row justify-content-center">
<div class="col-lg-6">

<a href="index.php" class="btn btn-sm btn-outline-secondary mb-3">
    <i class="bi bi-arrow-left me-1"></i>Volver
</a>

<div class="card-sim p-4">
    <h5 class="fw-bold mb-4">
        <i class="bi bi-arrow-up-circle me-2 text-success"></i>Montar Neumático en Equipo
    </h5>

    <?php if($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <?php if(empty($disponibles)): ?>
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle me-2"></i>
        No hay neumáticos disponibles para montar.
        <a href="form.php" class="alert-link ms-1">Registrar nuevo neumático</a>
    </div>
    <?php else: ?>
    <form method="POST">
        <?= csrfField() ?>

        <div class="mb-3">
            <label class="form-label fw-semibold">Neumático <span class="text-danger">*</span></label>
            <select name="neumatico_id" class="form-select" required>
                <option value="">— Seleccionar neumático —</option>
                <?php foreach($disponibles as $nm): ?>
                <option value="<?= $nm['id'] ?>" <?= $neumId==$nm['id']?'selected':'' ?>>
                    <?= h($nm['numero_serie']) ?>
                    <?= $nm['marca'] ? '— '.h($nm['marca']) : '' ?>
                    <?= $nm['modelo'] ? ' '.h($nm['modelo']) : '' ?>
                    <?= $nm['tamaño'] ? ' ('.h($nm['tamaño']).')' : '' ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Equipo <span class="text-danger">*</span></label>
            <select name="equipo_id" class="form-select" required>
                <option value="">— Seleccionar equipo —</option>
                <?php foreach($equipos as $eq): ?>
                <option value="<?= $eq['id'] ?>">
                    <?= h($eq['codigo_interno']) ?> — <?= h($eq['nombre']) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Posición</label>
            <input type="text" name="posicion" class="form-control"
                   placeholder="Ej: DD1, DI2, TP, TT..." value="">
            <div class="form-text">Posición en el equipo: DD=delantero derecho, DI=delantero izquierdo, etc.</div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Fecha de Instalación</label>
                <input type="date" name="instalado_en" class="form-control" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold">Horómetro al instalar</label>
                <div class="input-group">
                    <input type="number" name="horometro_instalacion" class="form-control" step="0.1" min="0" placeholder="0.0">
                    <span class="input-group-text">h</span>
                </div>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-success">
                <i class="bi bi-arrow-up-circle me-1"></i>Confirmar Montaje
            </button>
            <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
    <?php endif; ?>
</div>

</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
