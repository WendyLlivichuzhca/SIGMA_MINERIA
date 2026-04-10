<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('partes.crear', 'index.php');

$id = (int)($_GET['id'] ?? 0);
$editar = $id > 0;
$errors = [];
$parte = [];

if ($editar) {
    $stmt = db()->prepare("SELECT * FROM reportes_diarios WHERE id=?");
    $stmt->execute([$id]);
    $parte = $stmt->fetch();
    if (!$parte) {
        flash('danger', 'Parte no encontrado.');
        header('Location: index.php');
        exit;
    }
}

$fotosActuales = [];
if (!empty($parte['fotos'])) {
    $fotosActuales = json_decode($parte['fotos'], true);
    if (!is_array($fotosActuales)) {
        $fotosActuales = [];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    $data = [
        'equipo_id' => (int)($_POST['equipo_id'] ?? 0) ?: null,
        'operador_id' => (int)($_POST['operador_id'] ?? 0) ?: null,
        'supervisor_turno_id' => (int)($_POST['supervisor_turno_id'] ?? 0) ?: null,
        'fecha' => $_POST['fecha'] ?? date('Y-m-d'),
        'turno' => $_POST['turno'] ?? 'DIA',
        'horometro_inicio' => $_POST['horometro_inicio'] !== '' ? (float)$_POST['horometro_inicio'] : null,
        'horometro_fin' => $_POST['horometro_fin'] !== '' ? (float)$_POST['horometro_fin'] : null,
        'km_inicio' => $_POST['km_inicio'] !== '' ? (float)$_POST['km_inicio'] : null,
        'km_fin' => $_POST['km_fin'] !== '' ? (float)$_POST['km_fin'] : null,
        'incidentes' => trim($_POST['incidentes'] ?? '') ?: null,
        'observaciones' => trim($_POST['observaciones'] ?? '') ?: null,
    ];

    $registrarCombustible = isset($_POST['registrar_combustible']);
    $generarFalla = isset($_POST['generar_falla']);

    $combustible = [
        'tipo_combustible' => $_POST['tipo_combustible'] ?? 'DIESEL',
        'galones' => $_POST['galones'] !== '' ? (float)$_POST['galones'] : 0,
        'precio_unitario' => $_POST['precio_unitario'] !== '' ? (float)$_POST['precio_unitario'] : null,
        'galones_esperados' => $_POST['galones_esperados'] !== '' ? (float)$_POST['galones_esperados'] : null,
        'proveedor' => trim($_POST['proveedor'] ?? '') ?: null,
        'numero_factura' => trim($_POST['numero_factura'] ?? '') ?: null,
        'notas' => trim($_POST['notas_combustible'] ?? '') ?: null,
    ];

    $falla = [
        'titulo' => trim($_POST['falla_titulo'] ?? ''),
        'descripcion' => trim($_POST['falla_descripcion'] ?? ''),
        'tipo_falla' => $_POST['falla_tipo'] ?? 'MECANICA',
        'prioridad' => $_POST['falla_prioridad'] ?? 'MEDIA',
        'impacto_produccion' => $_POST['falla_impacto'] ?? 'NINGUNO',
        'horas_inactividad' => $_POST['falla_horas_inactividad'] !== '' ? (float)$_POST['falla_horas_inactividad'] : null,
        'ubicacion_id' => (int)($_POST['falla_ubicacion_id'] ?? 0) ?: null,
    ];

    if (!$data['equipo_id']) {
        $errors[] = 'El equipo es obligatorio.';
    }
    if (!$data['fecha']) {
        $errors[] = 'La fecha es obligatoria.';
    }
    if ($data['horometro_inicio'] !== null && $data['horometro_fin'] !== null && $data['horometro_fin'] < $data['horometro_inicio']) {
        $errors[] = 'El horometro final no puede ser menor al inicial.';
    }
    if ($data['km_inicio'] !== null && $data['km_fin'] !== null && $data['km_fin'] < $data['km_inicio']) {
        $errors[] = 'El kilometraje final no puede ser menor al inicial.';
    }
    if ($registrarCombustible && $combustible['galones'] <= 0) {
        $errors[] = 'Si vas a registrar combustible, los galones deben ser mayores a cero.';
    }
    if ($generarFalla) {
        if (!$falla['titulo']) {
            $errors[] = 'El titulo de la falla es obligatorio si deseas generarla desde el parte.';
        }
        if (!$falla['descripcion']) {
            $falla['descripcion'] = $data['incidentes'] ?: $data['observaciones'] ?: '';
        }
        if (!$falla['descripcion']) {
            $errors[] = 'La descripcion de la falla no puede quedar vacia.';
        }
    }

    if (empty($errors)) {
        try {
            $nuevasFotos = guardarArchivosSubidos('fotos', 'partes');
            $fotosParte = array_values(array_unique(array_merge($fotosActuales, $nuevasFotos)));
            $data['fotos'] = !empty($fotosParte) ? json_encode($fotosParte) : null;

            db()->beginTransaction();

            if ($editar) {
                $set = implode(',', array_map(function ($k) {
                    return "$k=?";
                }, array_keys($data)));
                $vals = array_values($data);
                $vals[] = $id;
                db()->prepare("UPDATE reportes_diarios SET $set, actualizado_en=NOW() WHERE id=?")->execute($vals);
                $parteId = $id;
            } else {
                $cols = implode(',', array_keys($data));
                $phs = implode(',', array_fill(0, count($data), '?'));
                db()->prepare("INSERT INTO reportes_diarios ($cols, creado_en, actualizado_en) VALUES ($phs, NOW(), NOW())")
                    ->execute(array_values($data));
                $parteId = (int)db()->lastInsertId();
            }

            if ($data['horometro_fin'] !== null && $data['equipo_id']) {
                db()->prepare("UPDATE equipos SET horometro_actual = GREATEST(horometro_actual, ?) WHERE id=?")
                    ->execute([$data['horometro_fin'], $data['equipo_id']]);
            }
            if ($data['km_fin'] !== null && $data['equipo_id']) {
                db()->prepare("UPDATE equipos SET odometro_actual = GREATEST(odometro_actual, ?) WHERE id=?")
                    ->execute([$data['km_fin'], $data['equipo_id']]);
            }

            $mensajesExtra = [];

            if ($registrarCombustible) {
                registrarAbastecimientoCombustible([
                    'equipo_id' => $data['equipo_id'],
                    'operador_id' => $data['operador_id'],
                    'fecha' => $data['fecha'],
                    'turno' => $data['turno'],
                    'tipo_combustible' => $combustible['tipo_combustible'],
                    'galones' => $combustible['galones'],
                    'precio_unitario' => $combustible['precio_unitario'],
                    'galones_esperados' => $combustible['galones_esperados'],
                    'horometro' => $data['horometro_fin'] ?? $data['horometro_inicio'],
                    'odometro' => $data['km_fin'] ?? $data['km_inicio'],
                    'proveedor' => $combustible['proveedor'],
                    'numero_factura' => $combustible['numero_factura'],
                    'notas' => 'Registrado desde parte diario #' . $parteId . ($combustible['notas'] ? ' - ' . $combustible['notas'] : ''),
                ], (int)$_SESSION['usuario_id']);
                $mensajesExtra[] = 'combustible vinculado';
            }

            if ($generarFalla) {
                $ultimo = db()->query("SELECT MAX(CAST(SUBSTRING(codigo, 5) AS UNSIGNED)) FROM reportes_fallas WHERE codigo LIKE 'FAL-%'")->fetchColumn();
                $codigo = 'FAL-' . str_pad(($ultimo ?? 0) + 1, 4, '0', STR_PAD_LEFT);

                db()->prepare("
                    INSERT INTO reportes_fallas (
                        codigo, equipo_id, reportado_por_id, ubicacion_id, titulo, descripcion,
                        tipo_falla, prioridad, estado, horas_inactividad, impacto_produccion,
                        fotos, detectado_en, sincronizado, creado_en, actualizado_en
                    ) VALUES (?,?,?,?,?,?,?,?, 'ABIERTA', ?,?,?, NOW(), 1, NOW(), NOW())
                ")->execute([
                    $codigo,
                    $data['equipo_id'],
                    $_SESSION['usuario_id'],
                    $falla['ubicacion_id'],
                    $falla['titulo'],
                    $falla['descripcion'] . "\n\nOrigen: Parte diario #{$parteId}",
                    $falla['tipo_falla'],
                    $falla['prioridad'],
                    $falla['horas_inactividad'],
                    $falla['impacto_produccion'],
                    $data['fotos'],
                ]);

                $fallaId = (int)db()->lastInsertId();

                if ($falla['impacto_produccion'] === 'TOTAL') {
                    db()->prepare("UPDATE equipos SET estado='EN_MANTENIMIENTO' WHERE id=?")
                        ->execute([$data['equipo_id']]);
                }

                $supervisores = db()->query("SELECT u.id FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE r.nombre IN ('Admin','Supervisor') AND u.activo=1")->fetchAll();
                foreach ($supervisores as $sup) {
                    db()->prepare("INSERT INTO notificaciones (usuario_id, tipo, titulo, mensaje, tipo_referencia, referencia_id) VALUES (?,?,?,?,?,?)")
                        ->execute([
                            $sup['id'],
                            'NUEVA_FALLA',
                            "Falla reportada desde parte: {$falla['titulo']}",
                            "Parte diario #{$parteId} - Equipo ID {$data['equipo_id']}",
                            'reportes_fallas',
                            $fallaId,
                        ]);
                }

                $mensajesExtra[] = 'falla generada';
            }

            db()->commit();

            $mensaje = $editar ? 'Parte actualizado correctamente.' : 'Parte diario registrado correctamente.';
            if (!empty($mensajesExtra)) {
                $mensaje .= ' Ademas: ' . implode(', ', $mensajesExtra) . '.';
            }

            flash('success', $mensaje);
            header('Location: index.php');
            exit;
        } catch (Throwable $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            $errors[] = $e->getMessage();
        }
    }

    $parte = array_merge($parte, $data);
    $fotosActuales = !empty($parte['fotos']) ? (json_decode($parte['fotos'], true) ?: []) : [];
}

$equipos = db()->query("SELECT id, nombre, codigo_interno FROM equipos WHERE estado!='BAJA' ORDER BY nombre")->fetchAll();
$operadores = db()->query("SELECT u.id, u.nombre FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE r.nombre IN ('Operador','Mecanico') AND u.activo=1 ORDER BY u.nombre")->fetchAll();
$supervisores = db()->query("SELECT u.id, u.nombre FROM usuarios u JOIN roles r ON r.id=u.rol_id WHERE r.nombre IN ('Supervisor','Admin') AND u.activo=1 ORDER BY u.nombre")->fetchAll();
$ubicaciones = db()->query("SELECT id, nombre FROM ubicaciones ORDER BY nombre")->fetchAll();

$pageTitle = $editar ? 'Editar Parte Diario' : 'Nuevo Parte Diario';
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="row justify-content-center">
<div class="col-lg-9">

<a href="index.php" class="btn btn-sm btn-outline-secondary mb-3">
    <i class="bi bi-arrow-left me-1"></i>Volver
</a>

<div class="card-sim p-4">
    <h5 class="fw-bold mb-4">
        <i class="bi bi-file-earmark-text me-2 text-primary"></i>
        <?= $editar ? 'Editar Parte Diario' : 'Registrar Parte Diario' ?>
    </h5>

    <?php if ($errors): ?>
    <div class="alert alert-danger">
        <ul class="mb-0"><?php foreach ($errors as $e): ?><li><?= h($e) ?></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <?= csrfField() ?>

        <div class="row g-3 mb-3">
            <div class="col-md-8">
                <label class="form-label fw-semibold">Equipo <span class="text-danger">*</span></label>
                <select name="equipo_id" class="form-select" required>
                    <option value="">- Seleccionar equipo -</option>
                    <?php foreach ($equipos as $eq): ?>
                    <option value="<?= $eq['id'] ?>" <?= ($parte['equipo_id'] ?? '') == $eq['id'] ? 'selected' : '' ?>>
                        <?= h($eq['codigo_interno']) ?> - <?= h($eq['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Fecha <span class="text-danger">*</span></label>
                <input type="date" name="fecha" class="form-control" required value="<?= h($parte['fecha'] ?? date('Y-m-d')) ?>">
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Turno</label>
                <select name="turno" class="form-select">
                    <option value="DIA" <?= ($parte['turno'] ?? 'DIA') === 'DIA' ? 'selected' : '' ?>>DIA</option>
                    <option value="NOCHE" <?= ($parte['turno'] ?? '') === 'NOCHE' ? 'selected' : '' ?>>NOCHE</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Operador</label>
                <select name="operador_id" class="form-select">
                    <option value="">- Sin asignar -</option>
                    <?php foreach ($operadores as $op): ?>
                    <option value="<?= $op['id'] ?>" <?= ($parte['operador_id'] ?? '') == $op['id'] ? 'selected' : '' ?>>
                        <?= h($op['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Supervisor de Turno</label>
                <select name="supervisor_turno_id" class="form-select">
                    <option value="">- Sin asignar -</option>
                    <?php foreach ($supervisores as $sv): ?>
                    <option value="<?= $sv['id'] ?>" <?= ($parte['supervisor_turno_id'] ?? '') == $sv['id'] ? 'selected' : '' ?>>
                        <?= h($sv['nombre']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <hr class="my-3">
        <h6 class="fw-bold text-muted mb-3"><i class="bi bi-speedometer me-2"></i>Lecturas del turno</h6>

        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label fw-semibold">Horometro Inicio</label>
                <div class="input-group input-group-sm">
                    <input type="number" name="horometro_inicio" class="form-control" step="0.1" min="0" value="<?= h($parte['horometro_inicio'] ?? '') ?>">
                    <span class="input-group-text">h</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Horometro Fin</label>
                <div class="input-group input-group-sm">
                    <input type="number" name="horometro_fin" class="form-control" step="0.1" min="0" value="<?= h($parte['horometro_fin'] ?? '') ?>">
                    <span class="input-group-text">h</span>
                </div>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Km Inicio</label>
                <input type="number" name="km_inicio" class="form-control form-control-sm" step="1" min="0" value="<?= h($parte['km_inicio'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Km Fin</label>
                <input type="number" name="km_fin" class="form-control form-control-sm" step="1" min="0" value="<?= h($parte['km_fin'] ?? '') ?>">
            </div>
        </div>

        <hr class="my-3">
        <h6 class="fw-bold text-muted mb-3"><i class="bi bi-chat-left-text me-2"></i>Novedades del turno</h6>

        <div class="mb-3">
            <label class="form-label fw-semibold">Incidentes / Fallas observadas</label>
            <textarea name="incidentes" class="form-control" rows="3" placeholder="Describe incidentes, fallas o anomalias observadas..."><?= h($parte['incidentes'] ?? '') ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Observaciones generales</label>
            <textarea name="observaciones" class="form-control" rows="3" placeholder="Condicion del equipo, actividades realizadas, etc..."><?= h($parte['observaciones'] ?? '') ?></textarea>
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold">Fotos / evidencia del turno</label>
            <input type="file" name="fotos[]" class="form-control" accept=".jpg,.jpeg,.png,.webp,.gif,.pdf" multiple>
            <div class="form-text">Puedes subir imagenes o PDF. Maximo 8 MB por archivo.</div>
            <?php if (!empty($fotosActuales)): ?>
            <div class="mt-3 d-flex flex-wrap gap-2">
                <?php foreach ($fotosActuales as $foto): ?>
                <a href="<?= h(assetUrl($foto)) ?>" class="btn btn-sm btn-outline-secondary" target="_blank">
                    <i class="bi bi-paperclip me-1"></i><?= h(basename($foto)) ?>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>

        <hr class="my-3">
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" id="swCombustible" name="registrar_combustible" <?= isset($_POST['registrar_combustible']) ? 'checked' : '' ?>>
            <label class="form-check-label fw-semibold" for="swCombustible">Registrar abastecimiento de combustible desde este parte</label>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label fw-semibold">Tipo Combustible</label>
                <select name="tipo_combustible" class="form-select">
                    <option value="DIESEL">DIESEL</option>
                    <option value="GASOLINA">GASOLINA</option>
                    <option value="GAS">GAS</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Galones</label>
                <input type="number" name="galones" class="form-control" step="0.01" min="0" value="<?= h($_POST['galones'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Precio Unitario</label>
                <input type="number" name="precio_unitario" class="form-control" step="0.0001" min="0" value="<?= h($_POST['precio_unitario'] ?? '') ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Galones Esperados</label>
                <input type="number" name="galones_esperados" class="form-control" step="0.01" min="0" value="<?= h($_POST['galones_esperados'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Proveedor</label>
                <input type="text" name="proveedor" class="form-control" value="<?= h($_POST['proveedor'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">No. Factura</label>
                <input type="text" name="numero_factura" class="form-control" value="<?= h($_POST['numero_factura'] ?? '') ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Notas de combustible</label>
                <input type="text" name="notas_combustible" class="form-control" value="<?= h($_POST['notas_combustible'] ?? '') ?>">
            </div>
        </div>

        <hr class="my-3">
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" role="switch" id="swFalla" name="generar_falla" <?= isset($_POST['generar_falla']) ? 'checked' : '' ?>>
            <label class="form-check-label fw-semibold" for="swFalla">Generar reporte de falla desde este parte</label>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label fw-semibold">Titulo de la falla</label>
                <input type="text" name="falla_titulo" class="form-control" value="<?= h($_POST['falla_titulo'] ?? '') ?>" placeholder="Ej: Ruido anormal en sistema hidraulico">
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Tipo</label>
                <select name="falla_tipo" class="form-select">
                    <?php foreach (['MECANICA','ELECTRICA','HIDRAULICA','NEUMATICA','ESTRUCTURAL','OTRO'] as $tipo): ?>
                    <option value="<?= $tipo ?>" <?= ($_POST['falla_tipo'] ?? 'MECANICA') === $tipo ? 'selected' : '' ?>><?= h($tipo) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Prioridad</label>
                <select name="falla_prioridad" class="form-select">
                    <?php foreach (['CRITICA','ALTA','MEDIA','BAJA'] as $prio): ?>
                    <option value="<?= $prio ?>" <?= ($_POST['falla_prioridad'] ?? 'MEDIA') === $prio ? 'selected' : '' ?>><?= h($prio) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label fw-semibold">Ubicacion</label>
                <select name="falla_ubicacion_id" class="form-select">
                    <option value="">- Sin ubicacion -</option>
                    <?php foreach ($ubicaciones as $ub): ?>
                    <option value="<?= $ub['id'] ?>" <?= (($_POST['falla_ubicacion_id'] ?? '') == $ub['id']) ? 'selected' : '' ?>><?= h($ub['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label fw-semibold">Impacto</label>
                <select name="falla_impacto" class="form-select">
                    <?php foreach (['NINGUNO','PARCIAL','TOTAL'] as $imp): ?>
                    <option value="<?= $imp ?>" <?= ($_POST['falla_impacto'] ?? 'NINGUNO') === $imp ? 'selected' : '' ?>><?= h($imp) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Horas Inactividad</label>
                <input type="number" name="falla_horas_inactividad" class="form-control" step="0.1" min="0" value="<?= h($_POST['falla_horas_inactividad'] ?? '') ?>">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold">Descripcion de la falla</label>
                <textarea name="falla_descripcion" class="form-control" rows="3" placeholder="Si lo dejas vacio, se usaran incidentes u observaciones del parte."><?= h($_POST['falla_descripcion'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="d-flex gap-2">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-save me-1"></i><?= $editar ? 'Guardar Cambios' : 'Registrar Parte' ?>
            </button>
            <a href="index.php" class="btn btn-outline-secondary">Cancelar</a>
        </div>
    </form>
</div>

</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
