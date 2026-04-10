<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('combustible.crear', 'index.php');

$pageTitle = 'Registrar Combustible';
$errors = [];

$form = [
    'equipo_id' => (string)($_POST['equipo_id'] ?? ''),
    'operador_id' => (string)($_POST['operador_id'] ?? ''),
    'fecha' => $_POST['fecha'] ?? date('Y-m-d'),
    'turno' => $_POST['turno'] ?? 'DIA',
    'tipo_combustible' => $_POST['tipo_combustible'] ?? 'DIESEL',
    'galones' => $_POST['galones'] ?? '',
    'precio_unitario' => $_POST['precio_unitario'] ?? '',
    'horometro' => $_POST['horometro'] ?? '',
    'odometro' => $_POST['odometro'] ?? '',
    'galones_esperados' => $_POST['galones_esperados'] ?? '',
    'proveedor' => $_POST['proveedor'] ?? '',
    'numero_factura' => $_POST['numero_factura'] ?? '',
    'notas' => $_POST['notas'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    $equipoId = (int)($form['equipo_id'] ?: 0);
    $galones = (float)($form['galones'] !== '' ? $form['galones'] : 0);

    if (!$equipoId) {
        $errors[] = 'Selecciona un equipo.';
    }
    if ($galones <= 0) {
        $errors[] = 'Los galones deben ser mayores a cero.';
    }
    if (!$form['fecha']) {
        $errors[] = 'La fecha es obligatoria.';
    }

    if (!$errors) {
        try {
            registrarAbastecimientoCombustible([
                'equipo_id' => $equipoId,
                'operador_id' => $form['operador_id'],
                'fecha' => $form['fecha'],
                'turno' => $form['turno'],
                'tipo_combustible' => $form['tipo_combustible'],
                'galones' => $form['galones'],
                'precio_unitario' => $form['precio_unitario'],
                'horometro' => $form['horometro'],
                'odometro' => $form['odometro'],
                'galones_esperados' => $form['galones_esperados'],
                'proveedor' => $form['proveedor'],
                'numero_factura' => $form['numero_factura'],
                'notas' => $form['notas'],
            ], (int)$_SESSION['usuario_id']);

            flash('success', 'Registro de combustible guardado correctamente.');
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}

$equipos = db()->query("
    SELECT id, nombre, codigo_interno
    FROM equipos
    WHERE estado != 'BAJA'
    ORDER BY nombre
")->fetchAll();

$operadores = db()->query("
    SELECT u.id, u.nombre
    FROM usuarios u
    JOIN roles r ON r.id = u.rol_id
    WHERE r.nombre IN ('Operador', 'Mecanico') AND u.activo = 1
    ORDER BY u.nombre
")->fetchAll();

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <a href="index.php" class="btn btn-outline-secondary btn-sm mb-3">
            <i class="bi bi-arrow-left me-1"></i>Volver
        </a>

        <div class="card p-4">
            <h5 class="fw-bold mb-2" style="color: var(--primary)">
                <i class="bi bi-fuel-pump me-2 text-warning"></i>Registrar abastecimiento
            </h5>
            <p class="text-muted small mb-4">
                Este formulario permite dejar trazabilidad completa del abastecimiento:
                equipo, operador, turno, consumo esperado, costo y referencia del proveedor.
            </p>

            <?php if ($errors): ?>
            <div class="alert alert-danger">
                <ul class="mb-0">
                    <?php foreach ($errors as $error): ?>
                    <li><?= h($error) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <?php endif; ?>

            <form method="POST">
                <?= csrfField() ?>

                <div class="row g-3 mb-3">
                    <div class="col-md-8">
                        <label class="form-label">Equipo <span class="text-danger">*</span></label>
                        <select name="equipo_id" class="form-select" required>
                            <option value="">-- Seleccionar equipo --</option>
                            <?php foreach ($equipos as $eq): ?>
                            <option value="<?= $eq['id'] ?>" <?= $form['equipo_id'] === (string)$eq['id'] ? 'selected' : '' ?>>
                                <?= h($eq['codigo_interno']) ?> - <?= h($eq['nombre']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Turno</label>
                        <select name="turno" class="form-select">
                            <option value="DIA" <?= $form['turno'] === 'DIA' ? 'selected' : '' ?>>DIA</option>
                            <option value="NOCHE" <?= $form['turno'] === 'NOCHE' ? 'selected' : '' ?>>NOCHE</option>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Fecha <span class="text-danger">*</span></label>
                        <input type="date" name="fecha" class="form-control" value="<?= h($form['fecha']) ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Tipo de combustible</label>
                        <select name="tipo_combustible" class="form-select">
                            <option value="DIESEL" <?= $form['tipo_combustible'] === 'DIESEL' ? 'selected' : '' ?>>Diesel</option>
                            <option value="GASOLINA" <?= $form['tipo_combustible'] === 'GASOLINA' ? 'selected' : '' ?>>Gasolina</option>
                            <option value="GAS" <?= $form['tipo_combustible'] === 'GAS' ? 'selected' : '' ?>>Gas</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Operador</label>
                        <select name="operador_id" class="form-select">
                            <option value="">-- Usuario actual --</option>
                            <?php foreach ($operadores as $op): ?>
                            <option value="<?= $op['id'] ?>" <?= $form['operador_id'] === (string)$op['id'] ? 'selected' : '' ?>>
                                <?= h($op['nombre']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label">Galones <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="number" name="galones" class="form-control" step="0.01" min="0" value="<?= h($form['galones']) ?>" required>
                            <span class="input-group-text">gal</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Galones esperados</label>
                        <div class="input-group">
                            <input type="number" name="galones_esperados" class="form-control" step="0.01" min="0" value="<?= h($form['galones_esperados']) ?>" placeholder="Auto si vacio">
                            <span class="input-group-text">gal</span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Precio unitario</label>
                        <div class="input-group">
                            <span class="input-group-text">$</span>
                            <input type="number" name="precio_unitario" class="form-control" step="0.0001" min="0" value="<?= h($form['precio_unitario']) ?>">
                        </div>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Horometro al abastecer</label>
                        <div class="input-group">
                            <input type="number" name="horometro" class="form-control" step="0.01" min="0" value="<?= h($form['horometro']) ?>">
                            <span class="input-group-text">h</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Odometro / Km</label>
                        <input type="number" name="odometro" class="form-control" step="0.01" min="0" value="<?= h($form['odometro']) ?>">
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label">Proveedor</label>
                        <input type="text" name="proveedor" class="form-control" value="<?= h($form['proveedor']) ?>" placeholder="Ej: Petroecuador">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Numero de factura</label>
                        <input type="text" name="numero_factura" class="form-control" value="<?= h($form['numero_factura']) ?>" placeholder="Ej: 001-001-000123">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Notas</label>
                    <textarea name="notas" class="form-control" rows="3" placeholder="Observaciones adicionales..."><?= h($form['notas']) ?></textarea>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-warning">
                        <i class="bi bi-save me-1"></i>Guardar registro
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
