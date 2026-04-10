<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('planes.editar', 'index.php');

$id = (int)($_GET['id'] ?? 0);
$editar = $id > 0;
$errors = [];
$plan = [];
$tareasPlan = [];

if ($editar) {
    $stmt = db()->prepare("SELECT * FROM planes_mantenimiento WHERE id=?");
    $stmt->execute([$id]);
    $plan = $stmt->fetch();

    if (!$plan) {
        flash('danger', 'Plan no encontrado.');
        header('Location: index.php');
        exit;
    }

    $stmtTareas = db()->prepare("
        SELECT *
        FROM tareas_plan_mantenimiento
        WHERE plan_id = ?
        ORDER BY orden, id
    ");
    $stmtTareas->execute([$id]);
    $tareasPlan = $stmtTareas->fetchAll();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    $data = [
        'nombre' => trim($_POST['nombre'] ?? ''),
        'equipo_id' => (int)($_POST['equipo_id'] ?? 0) ?: null,
        'categoria_id' => (int)($_POST['categoria_id'] ?? 0) ?: null,
        'tipo' => $_POST['tipo'] ?? 'HORAS',
        'intervalo_horas' => (float)($_POST['intervalo_horas'] ?? 0) ?: null,
        'intervalo_km' => (float)($_POST['intervalo_km'] ?? 0) ?: null,
        'intervalo_dias' => (int)($_POST['intervalo_dias'] ?? 0) ?: null,
        'descripcion' => trim($_POST['descripcion'] ?? '') ?: null,
        'horas_estimadas' => (float)($_POST['horas_estimadas'] ?? 0) ?: null,
        'activo' => isset($_POST['activo']) ? 1 : 0,
        'proximo_vencimiento' => normalizarFechaHoraLocal($_POST['proximo_vencimiento'] ?? null),
    ];

    $titulos = $_POST['task_tarea'] ?? [];
    $descripciones = $_POST['task_descripcion'] ?? [];
    $minutos = $_POST['task_minutos'] ?? [];
    $repuestosIds = $_POST['task_repuesto_id'] ?? [];
    $cantidades = $_POST['task_repuesto_cantidad'] ?? [];

    $tareasPlan = [];
    $maxRows = max(count($titulos), count($descripciones), count($minutos), count($repuestosIds), count($cantidades));
    for ($i = 0; $i < $maxRows; $i++) {
        $tarea = trim((string)($titulos[$i] ?? ''));
        $descripcion = trim((string)($descripciones[$i] ?? ''));
        $minutosEstimados = trim((string)($minutos[$i] ?? ''));
        $repuestoId = (int)($repuestosIds[$i] ?? 0);
        $repuestoCantidad = trim((string)($cantidades[$i] ?? ''));

        $hayContenido = $tarea !== ''
            || $descripcion !== ''
            || $minutosEstimados !== ''
            || $repuestoId > 0
            || $repuestoCantidad !== '';

        if (!$hayContenido) {
            continue;
        }

        if ($tarea === '') {
            $errors[] = 'Cada tarea prevista debe tener un nombre.';
            continue;
        }

        $tareasPlan[] = [
            'tarea' => $tarea,
            'descripcion' => $descripcion,
            'minutos_estimados' => $minutosEstimados !== '' ? (int)$minutosEstimados : null,
            'repuesto_id' => $repuestoId ?: null,
            'repuesto_cantidad' => $repuestoCantidad !== '' ? (float)$repuestoCantidad : null,
        ];
    }

    if (!$data['nombre']) {
        $errors[] = 'El nombre del plan es obligatorio.';
    }
    if (!$data['equipo_id'] && !$data['categoria_id']) {
        $errors[] = 'Selecciona un equipo o una categoria.';
    }

    if (!$errors) {
        $pdo = db();
        $pdo->beginTransaction();

        try {
            if ($editar) {
                $data['actualizado_por_id'] = $_SESSION['usuario_id'];
                $set = implode(',', array_map(function ($campo) {
                    return $campo . '=?';
                }, array_keys($data)));

                $valores = array_values($data);
                $valores[] = $id;
                $pdo->prepare("UPDATE planes_mantenimiento SET $set, actualizado_en=NOW() WHERE id=?")->execute($valores);
                $planId = $id;
            } else {
                $data['creado_por_id'] = $_SESSION['usuario_id'];
                $cols = implode(',', array_keys($data));
                $phs = implode(',', array_fill(0, count($data), '?'));
                $pdo->prepare("
                    INSERT INTO planes_mantenimiento ($cols, creado_en, actualizado_en)
                    VALUES ($phs, NOW(), NOW())
                ")->execute(array_values($data));
                $planId = (int)$pdo->lastInsertId();
            }

            guardarTareasPlanMantenimiento($planId, $tareasPlan);
            $pdo->commit();

            flash('success', $editar ? 'Plan actualizado.' : 'Plan creado correctamente.');
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'No se pudo guardar el plan: ' . $e->getMessage();
        }
    }

    $plan = array_merge($plan, $data);
}

if (!$tareasPlan) {
    $tareasPlan = [[
        'tarea' => '',
        'descripcion' => '',
        'minutos_estimados' => null,
        'repuesto_id' => null,
        'repuesto_cantidad' => null,
    ]];
}

$equipos = db()->query("
    SELECT id, nombre, codigo_interno
    FROM equipos
    WHERE estado != 'BAJA'
    ORDER BY nombre
")->fetchAll();

$categorias = db()->query("
    SELECT id, nombre
    FROM categorias_equipos
    ORDER BY nombre
")->fetchAll();

$repuestos = db()->query("
    SELECT id, nombre, codigo
    FROM repuestos
    WHERE activo = 1
    ORDER BY nombre
")->fetchAll();

$repuestoOptions = '<option value="">-- Sin repuesto --</option>';
foreach ($repuestos as $repuesto) {
    $repuestoOptions .= '<option value="' . (int)$repuesto['id'] . '">' .
        h($repuesto['codigo']) . ' - ' . h($repuesto['nombre']) . '</option>';
}

$proximoVencimientoInput = '';
if (!empty($plan['proximo_vencimiento'])) {
    $timestamp = strtotime(str_replace('T', ' ', (string)$plan['proximo_vencimiento']));
    if ($timestamp) {
        $proximoVencimientoInput = date('Y-m-d\TH:i', $timestamp);
    }
}

$selectedRepuestos = array_map(function ($tarea) {
    return (string)($tarea['repuesto_id'] ?? '');
}, $tareasPlan);

$pageTitle = $editar ? 'Editar Plan de Mantenimiento' : 'Nuevo Plan de Mantenimiento';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="row justify-content-center">
    <div class="col-xl-10">
        <a href="index.php" class="btn btn-sm btn-outline-secondary mb-3">
            <i class="bi bi-arrow-left me-1"></i>Volver
        </a>

        <div class="card-sim p-4">
            <h5 class="fw-bold mb-4">
                <i class="bi bi-calendar-check me-2 text-primary"></i>
                <?= $editar ? 'Editar Plan de Mantenimiento' : 'Nuevo Plan de Mantenimiento' ?>
            </h5>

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

                <div class="mb-3">
                    <label class="form-label fw-semibold">Nombre del plan <span class="text-danger">*</span></label>
                    <input
                        type="text"
                        name="nombre"
                        class="form-control"
                        required
                        value="<?= h($plan['nombre'] ?? '') ?>"
                        placeholder="Ej: Cambio de aceite y filtros 250h"
                    >
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Equipo especifico</label>
                        <select name="equipo_id" class="form-select">
                            <option value="">-- Por categoria --</option>
                            <?php foreach ($equipos as $eq): ?>
                            <option value="<?= $eq['id'] ?>" <?= (string)($plan['equipo_id'] ?? '') === (string)$eq['id'] ? 'selected' : '' ?>>
                                <?= h($eq['codigo_interno']) ?> - <?= h($eq['nombre']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Categoria de equipos</label>
                        <select name="categoria_id" class="form-select">
                            <option value="">-- Equipo especifico --</option>
                            <?php foreach ($categorias as $cat): ?>
                            <option value="<?= $cat['id'] ?>" <?= (string)($plan['categoria_id'] ?? '') === (string)$cat['id'] ? 'selected' : '' ?>>
                                <?= h($cat['nombre']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Tipo de intervalo</label>
                        <select name="tipo" class="form-select">
                            <?php foreach (['HORAS', 'KILOMETRAJE', 'CALENDARIO', 'MIXTO'] as $tipo): ?>
                            <option value="<?= $tipo ?>" <?= ($plan['tipo'] ?? 'HORAS') === $tipo ? 'selected' : '' ?>><?= $tipo ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Intervalo horas</label>
                        <input type="number" name="intervalo_horas" class="form-control" step="0.5" min="0" value="<?= h($plan['intervalo_horas'] ?? '') ?>" placeholder="Ej: 250">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Intervalo km</label>
                        <input type="number" name="intervalo_km" class="form-control" step="1" min="0" value="<?= h($plan['intervalo_km'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Intervalo dias</label>
                        <input type="number" name="intervalo_dias" class="form-control" step="1" min="0" value="<?= h($plan['intervalo_dias'] ?? '') ?>" placeholder="Ej: 30">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Horas estimadas OT</label>
                        <input type="number" name="horas_estimadas" class="form-control" step="0.5" min="0" value="<?= h($plan['horas_estimadas'] ?? '') ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Proximo vencimiento</label>
                        <input type="datetime-local" name="proximo_vencimiento" class="form-control" value="<?= h($proximoVencimientoInput) ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label fw-semibold">Descripcion / procedimiento</label>
                    <textarea name="descripcion" class="form-control" rows="4" placeholder="Detalla el procedimiento general del preventivo..."><?= h($plan['descripcion'] ?? '') ?></textarea>
                </div>

                <div class="card border-0 bg-light-subtle p-3 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h6 class="mb-1 fw-bold">Checklist y repuestos previstos</h6>
                            <div class="text-muted small">Estas tareas pasaran a la OT preventiva y pueden reservar repuestos automaticamente.</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary" id="btnAddTask">
                            <i class="bi bi-plus-circle me-1"></i>Agregar tarea
                        </button>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0" id="tablaTareasPlan">
                            <thead class="table-light">
                                <tr>
                                    <th style="min-width: 220px;">Tarea</th>
                                    <th style="min-width: 220px;">Descripcion</th>
                                    <th style="width: 120px;">Minutos</th>
                                    <th style="min-width: 220px;">Repuesto previsto</th>
                                    <th style="width: 120px;">Cantidad</th>
                                    <th style="width: 60px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($tareasPlan as $index => $tarea): ?>
                                <tr data-selected-repuesto="<?= h($selectedRepuestos[$index] ?? '') ?>">
                                    <td>
                                        <input type="text" name="task_tarea[]" class="form-control form-control-sm" value="<?= h($tarea['tarea'] ?? '') ?>" placeholder="Ej: Cambiar filtro principal">
                                    </td>
                                    <td>
                                        <input type="text" name="task_descripcion[]" class="form-control form-control-sm" value="<?= h($tarea['descripcion'] ?? '') ?>" placeholder="Detalle breve">
                                    </td>
                                    <td>
                                        <input type="number" name="task_minutos[]" class="form-control form-control-sm" min="0" step="1" value="<?= h($tarea['minutos_estimados'] ?? '') ?>">
                                    </td>
                                    <td>
                                        <select name="task_repuesto_id[]" class="form-select form-select-sm">
                                            <?= $repuestoOptions ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" name="task_repuesto_cantidad[]" class="form-control form-control-sm" min="0" step="0.01" value="<?= h($tarea['repuesto_cantidad'] ?? '') ?>">
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-sm btn-outline-danger btnRemoveTask">
                                            <i class="bi bi-x-lg"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mb-4 form-check">
                    <input class="form-check-input" type="checkbox" name="activo" id="chkActivo" value="1" <?= !$editar || !empty($plan['activo']) ? 'checked' : '' ?>>
                    <label class="form-check-label fw-semibold" for="chkActivo">Plan activo</label>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i><?= $editar ? 'Guardar cambios' : 'Crear plan' ?>
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</div>

<template id="tplTaskRow">
    <tr>
        <td>
            <input type="text" name="task_tarea[]" class="form-control form-control-sm" placeholder="Ej: Cambiar filtro principal">
        </td>
        <td>
            <input type="text" name="task_descripcion[]" class="form-control form-control-sm" placeholder="Detalle breve">
        </td>
        <td>
            <input type="number" name="task_minutos[]" class="form-control form-control-sm" min="0" step="1">
        </td>
        <td>
            <select name="task_repuesto_id[]" class="form-select form-select-sm">
                <?= $repuestoOptions ?>
            </select>
        </td>
        <td>
            <input type="number" name="task_repuesto_cantidad[]" class="form-control form-control-sm" min="0" step="0.01">
        </td>
        <td class="text-center">
            <button type="button" class="btn btn-sm btn-outline-danger btnRemoveTask">
                <i class="bi bi-x-lg"></i>
            </button>
        </td>
    </tr>
</template>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var tabla = document.querySelector('#tablaTareasPlan tbody');
    var template = document.getElementById('tplTaskRow');
    var addButton = document.getElementById('btnAddTask');

    function syncTaskSelects() {
        var rows = tabla.querySelectorAll('tr');
        rows.forEach(function (row) {
            var selected = row.getAttribute('data-selected-repuesto');
            var select = row.querySelector('select[name="task_repuesto_id[]"]');
            if (select && selected) {
                select.value = selected;
                row.removeAttribute('data-selected-repuesto');
            }

            var removeButton = row.querySelector('.btnRemoveTask');
            if (removeButton) {
                removeButton.disabled = rows.length === 1;
            }
        });
    }

    addButton.addEventListener('click', function () {
        var clone = template.content.cloneNode(true);
        tabla.appendChild(clone);
        syncTaskSelects();
    });

    tabla.addEventListener('click', function (event) {
        var button = event.target.closest('.btnRemoveTask');
        if (!button) {
            return;
        }

        if (tabla.querySelectorAll('tr').length <= 1) {
            return;
        }

        button.closest('tr').remove();
        syncTaskSelects();
    });

    syncTaskSelects();
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
