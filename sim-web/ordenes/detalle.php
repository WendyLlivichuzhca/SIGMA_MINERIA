<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('ordenes.ver', 'kanban.php');

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: kanban.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'cambiar_estado') {
        $nuevo = $_POST['nuevo_estado'] ?? '';
        $validos = ['PENDIENTE', 'EN_PROCESO', 'PAUSADA', 'COMPLETADA', 'CANCELADA'];

        if (in_array($nuevo, $validos, true)) {
            try {
                db()->beginTransaction();

                $extra = '';
                if ($nuevo === 'EN_PROCESO') {
                    $extra = ", iniciado_en = COALESCE(iniciado_en, NOW())";
                }
                if ($nuevo === 'COMPLETADA') {
                    $extra = ", completado_en = NOW()";
                }

                db()->prepare("UPDATE ordenes_trabajo SET estado=?, actualizado_por_id=? $extra, actualizado_en=NOW() WHERE id=?")
                    ->execute([$nuevo, $_SESSION['usuario_id'], $id]);

                if (in_array($nuevo, ['COMPLETADA', 'CANCELADA'], true)) {
                    liberarReservasPendientes(
                        'ORDEN_TRABAJO',
                        $id,
                        (int)$_SESSION['usuario_id'],
                        1,
                        'Liberacion automatica por cierre de OT'
                    );
                }

                if ($nuevo === 'COMPLETADA') {
                    $stmtRelacion = db()->prepare("SELECT reporte_falla_id, equipo_id FROM ordenes_trabajo WHERE id=?");
                    $stmtRelacion->execute([$id]);
                    $relacion = $stmtRelacion->fetch();

                    if ($relacion && $relacion['reporte_falla_id']) {
                        db()->prepare("UPDATE reportes_fallas SET estado='RESUELTA', resuelto_en=NOW() WHERE id=? AND estado IN ('ABIERTA','EN_PROCESO')")
                            ->execute([$relacion['reporte_falla_id']]);
                    }

                    if ($relacion && $relacion['equipo_id']) {
                        db()->prepare("UPDATE equipos SET estado='OPERATIVO' WHERE id=? AND estado='EN_MANTENIMIENTO'")
                            ->execute([$relacion['equipo_id']]);
                    }
                }

                db()->commit();
                flash('success', 'Estado actualizado.');
            } catch (Throwable $e) {
                if (db()->inTransaction()) {
                    db()->rollBack();
                }
                flash('danger', 'No se pudo actualizar el estado: ' . $e->getMessage());
            }
        }
    } elseif ($accion === 'guardar_horas') {
        $horasReales = (float)($_POST['horas_reales'] ?? 0) ?: null;
        $horasInact = (float)($_POST['horas_inactividad'] ?? 0) ?: null;
        $costoMano = (float)($_POST['costo_mano_obra'] ?? 0);
        $causa = trim($_POST['causa_raiz'] ?? '');
        $notas = trim($_POST['notas'] ?? '');

        $costoMat = db()->prepare("SELECT COALESCE(SUM(costo_total),0) FROM materiales_ordenes_trabajo WHERE orden_trabajo_id=?");
        $costoMat->execute([$id]);
        $costoMateriales = (float)$costoMat->fetchColumn();

        db()->prepare("
            UPDATE ordenes_trabajo
            SET horas_reales=?, horas_inactividad=?, costo_mano_obra=?,
                costo_materiales=?, costo_total=?, causa_raiz=?, notas=?,
                actualizado_por_id=?, actualizado_en=NOW()
            WHERE id=?
        ")->execute([
            $horasReales,
            $horasInact,
            $costoMano,
            $costoMateriales,
            $costoMano + $costoMateriales,
            $causa ?: null,
            $notas ?: null,
            $_SESSION['usuario_id'],
            $id,
        ]);

        flash('success', 'Datos guardados.');
    } elseif ($accion === 'reservar_material') {
        $repId = (int)($_POST['repuesto_id'] ?? 0) ?: null;
        $cant = (float)($_POST['cantidad'] ?? 0);

        if (!$repId) {
            flash('danger', 'Selecciona un repuesto para reservar.');
        } elseif ($cant <= 0) {
            flash('danger', 'La cantidad debe ser mayor a cero.');
        } else {
            try {
                registrarMovimientoInventario(
                    $repId,
                    'RESERVA',
                    $cant,
                    null,
                    'Reserva para OT #' . $id,
                    (int)$_SESSION['usuario_id'],
                    1,
                    'ORDEN_TRABAJO',
                    $id
                );
                flash('success', 'Repuesto reservado para la OT.');
            } catch (Throwable $e) {
                flash('danger', 'No se pudo reservar el repuesto: ' . $e->getMessage());
            }
        }
    } elseif ($accion === 'agregar_material') {
        $desc = trim($_POST['descripcion'] ?? '');
        $cant = (float)($_POST['cantidad'] ?? 1);
        $costo = ($_POST['costo_unitario'] ?? '') !== '' ? (float)$_POST['costo_unitario'] : null;
        $repId = (int)($_POST['repuesto_id'] ?? 0) ?: null;

        if (!$desc) {
            flash('danger', 'La descripcion del material es obligatoria.');
        } elseif ($cant <= 0) {
            flash('danger', 'La cantidad debe ser mayor a cero.');
        } else {
            try {
                db()->beginTransaction();

                if ($repId) {
                    if ($costo === null) {
                        $snapshot = snapshotInventario($repId);
                        $costo = $snapshot['costo_unitario'];
                    }

                    liberarReservaReferenciaRepuesto(
                        'ORDEN_TRABAJO',
                        $id,
                        $repId,
                        $cant,
                        (int)$_SESSION['usuario_id'],
                        1,
                        'Liberacion por consumo de material'
                    );

                    registrarMovimientoInventario(
                        $repId,
                        'EGRESO',
                        $cant,
                        $costo,
                        'Consumo de material en OT #' . $id,
                        (int)$_SESSION['usuario_id'],
                        1,
                        'ORDEN_TRABAJO',
                        $id
                    );
                }

                db()->prepare("
                    INSERT INTO materiales_ordenes_trabajo (orden_trabajo_id, repuesto_id, descripcion, cantidad, costo_unitario, costo_total, de_inventario)
                    VALUES (?,?,?,?,?,?,?)
                ")->execute([
                    $id,
                    $repId,
                    $desc,
                    $cant,
                    $costo ?? 0,
                    $cant * ($costo ?? 0),
                    $repId ? 1 : 0,
                ]);

                recalcularCostosOrdenTrabajo($id);
                db()->commit();
                flash('success', 'Material agregado.');
            } catch (Throwable $e) {
                if (db()->inTransaction()) {
                    db()->rollBack();
                }
                flash('danger', 'No se pudo agregar el material: ' . $e->getMessage());
            }
        }
    } elseif ($accion === 'checklist_toggle') {
        $checkId = (int)($_POST['check_id'] ?? 0);
        $current = db()->prepare("SELECT completado FROM checklists_ordenes_trabajo WHERE id=? AND orden_trabajo_id=?");
        $current->execute([$checkId, $id]);
        $row = $current->fetch();
        if ($row) {
            $nuevo = $row['completado'] ? 0 : 1;
            db()->prepare("UPDATE checklists_ordenes_trabajo SET completado=?, completado_en=? WHERE id=?")
                ->execute([$nuevo, $nuevo ? date('Y-m-d H:i:s') : null, $checkId]);
        }
    } elseif ($accion === 'add_checklist') {
        $tarea = trim($_POST['tarea'] ?? '');
        if ($tarea) {
            $ord = db()->prepare("SELECT COALESCE(MAX(orden),0)+1 FROM checklists_ordenes_trabajo WHERE orden_trabajo_id=?");
            $ord->execute([$id]);
            db()->prepare("INSERT INTO checklists_ordenes_trabajo (orden_trabajo_id, tarea, orden) VALUES (?,?,?)")
                ->execute([$id, $tarea, (int)$ord->fetchColumn()]);
        }
    }

    header("Location: detalle.php?id=$id");
    exit;
}

$stmt = db()->prepare("
    SELECT ot.*,
           e.nombre AS equipo, e.codigo_interno AS eq_codigo,
           u1.nombre AS asignado_nombre,
           u2.nombre AS creado_nombre,
           rf.codigo AS falla_codigo, rf.titulo AS falla_titulo,
           ub.nombre AS ubicacion
    FROM ordenes_trabajo ot
    LEFT JOIN equipos e ON e.id = ot.equipo_id
    LEFT JOIN usuarios u1 ON u1.id = ot.asignado_a_id
    LEFT JOIN usuarios u2 ON u2.id = ot.creado_por_id
    LEFT JOIN reportes_fallas rf ON rf.id = ot.reporte_falla_id
    LEFT JOIN ubicaciones ub ON ub.id = ot.ubicacion_id
    WHERE ot.id = ?
");
$stmt->execute([$id]);
$ot = $stmt->fetch();
if (!$ot) {
    flash('danger', 'OT no encontrada.');
    header('Location: kanban.php');
    exit;
}

$checklist = db()->prepare("SELECT * FROM checklists_ordenes_trabajo WHERE orden_trabajo_id=? ORDER BY orden");
$checklist->execute([$id]);
$checks = $checklist->fetchAll();
$totalChecks = count($checks);
$checkOk = count(array_filter($checks, function ($c) {
    return $c['completado'];
}));
$pctCheck = $totalChecks > 0 ? round(($checkOk / $totalChecks) * 100) : 0;

$materiales = db()->prepare("
    SELECT m.*, r.numero_parte
    FROM materiales_ordenes_trabajo m
    LEFT JOIN repuestos r ON r.id = m.repuesto_id
    WHERE m.orden_trabajo_id = ?
");
$materiales->execute([$id]);
$mats = $materiales->fetchAll();

$reservas = db()->prepare("
    SELECT r.id, r.numero_parte, r.nombre,
           SUM(
               CASE
                   WHEN mi.tipo = 'RESERVA' THEN mi.cantidad
                   WHEN mi.tipo = 'LIBERACION' THEN -mi.cantidad
                   ELSE 0
               END
           ) AS reservado
    FROM movimientos_inventario mi
    INNER JOIN repuestos r ON r.id = mi.repuesto_id
    WHERE mi.tipo_referencia = 'ORDEN_TRABAJO'
      AND mi.referencia_id = ?
    GROUP BY r.id, r.numero_parte, r.nombre
    HAVING reservado > 0
    ORDER BY r.nombre
");
$reservas->execute([$id]);
$reservadosOt = $reservas->fetchAll();

$repuestos = db()->query("
    SELECT r.id, r.numero_parte, r.nombre, r.stock_actual, r.costo_unitario,
           COALESCE(i.reservado, 0) AS reservado
    FROM repuestos r
    LEFT JOIN inventario i ON i.repuesto_id = r.id AND i.bodega_id = 1
    WHERE (r.stock_actual - COALESCE(i.reservado, 0)) > 0
    ORDER BY r.nombre
")->fetchAll();

$pageTitle = 'OT ' . h($ot['codigo']);
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <a href="kanban.php" class="btn btn-sm btn-outline-secondary me-2">
            <i class="bi bi-arrow-left me-1"></i>Kanban
        </a>
        <span class="font-monospace text-muted"><?= h($ot['codigo']) ?></span>
    </div>
    <?php if (esSupervisor()): ?>
    <div class="dropdown">
        <button class="btn btn-sm btn-primary dropdown-toggle" data-bs-toggle="dropdown">
            Cambiar Estado
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <?php foreach ([
                'PENDIENTE' => 'Pendiente',
                'EN_PROCESO' => 'En Proceso',
                'PAUSADA' => 'Pausada',
                'COMPLETADA' => 'Completada',
                'CANCELADA' => 'Cancelada',
            ] as $est => $lbl): ?>
            <?php if ($est !== $ot['estado']): ?>
            <li>
                <form method="POST" class="d-inline">
                    <?= csrfField() ?>
                    <input type="hidden" name="accion" value="cambiar_estado">
                    <input type="hidden" name="nuevo_estado" value="<?= $est ?>">
                    <button type="submit" class="dropdown-item"><?= h($lbl) ?></button>
                </form>
            </li>
            <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php endif; ?>
</div>

<div class="row g-3">
    <div class="col-md-8">
        <div class="card-sim p-4 mb-3 border-start border-4 border-<?= $ot['prioridad'] === 'CRITICA' ? 'danger' : ($ot['prioridad'] === 'ALTA' ? 'warning' : 'primary') ?> rounded-0 rounded-end">
            <div class="d-flex justify-content-between align-items-start mb-2">
                <div>
                    <span class="badge bg-secondary mb-1"><?= h($ot['tipo']) ?></span>
                    <h5 class="fw-bold mb-0"><?= h($ot['titulo']) ?></h5>
                </div>
                <div class="d-flex gap-2">
                    <?= badgePrioridad($ot['prioridad']) ?>
                    <?= badgeEstadoOT($ot['estado']) ?>
                </div>
            </div>
            <div class="text-muted small mb-3">
                <i class="bi bi-truck me-1"></i><strong><?= h($ot['equipo']) ?></strong> (<?= h($ot['eq_codigo']) ?>)
                <?php if ($ot['ubicacion']): ?> - <i class="bi bi-geo-alt me-1"></i><?= h($ot['ubicacion']) ?><?php endif; ?>
            </div>

            <?php if ($ot['descripcion']): ?>
            <p class="mb-3"><?= nl2br(h($ot['descripcion'])) ?></p>
            <?php endif; ?>

            <?php if ($ot['falla_codigo']): ?>
            <div class="alert alert-warning py-2 mb-0">
                <i class="bi bi-exclamation-triangle me-2"></i>
                Originada por falla:
                <a href="../fallas/detalle.php?id=<?= $ot['reporte_falla_id'] ?>" class="fw-semibold">
                    <?= h($ot['falla_codigo']) ?> - <?= h(limitar($ot['falla_titulo'], 50)) ?>
                </a>
            </div>
            <?php endif; ?>
        </div>

        <div class="card-sim mb-3">
            <div class="card-header bg-white fw-semibold border-bottom d-flex justify-content-between align-items-center px-3 py-2">
                <span><i class="bi bi-list-check me-2"></i>Checklist de tareas</span>
                <span class="text-muted small"><?= $checkOk ?>/<?= $totalChecks ?> (<?= $pctCheck ?>%)</span>
            </div>
            <?php if ($totalChecks > 0): ?>
            <div class="progress" style="height:4px;border-radius:0">
                <div class="progress-bar bg-success" style="width:<?= $pctCheck ?>%"></div>
            </div>
            <?php endif; ?>
            <div class="p-3">
                <?php foreach ($checks as $chk): ?>
                <form method="POST" class="d-flex align-items-center gap-2 mb-2">
                    <?= csrfField() ?>
                    <input type="hidden" name="accion" value="checklist_toggle">
                    <input type="hidden" name="check_id" value="<?= $chk['id'] ?>">
                    <button type="submit" class="btn btn-sm p-0 border-0 bg-transparent">
                        <i class="bi bi-<?= $chk['completado'] ? 'check-circle-fill text-success' : 'circle text-muted' ?> fs-5"></i>
                    </button>
                    <span class="<?= $chk['completado'] ? 'text-decoration-line-through text-muted' : '' ?>">
                        <?= h($chk['tarea']) ?>
                    </span>
                    <?php if ($chk['completado'] && $chk['completado_en']): ?>
                    <span class="text-muted ms-auto" style="font-size:.72rem"><?= fechaHora($chk['completado_en']) ?></span>
                    <?php endif; ?>
                </form>
                <?php endforeach; ?>

                <?php if (esMecanico()): ?>
                <form method="POST" class="d-flex gap-2 mt-3">
                    <?= csrfField() ?>
                    <input type="hidden" name="accion" value="add_checklist">
                    <input type="text" name="tarea" class="form-control form-control-sm" placeholder="Agregar tarea..." required>
                    <button class="btn btn-sm btn-outline-primary">+ Agregar</button>
                </form>
                <?php endif; ?>

                <?php if (empty($checks)): ?>
                <div class="text-center text-muted py-3 small">Sin tareas en el checklist</div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card-sim mb-3">
            <div class="card-header bg-white fw-semibold border-bottom px-3 py-2">
                <i class="bi bi-boxes me-2"></i>Materiales y repuestos utilizados
            </div>

            <?php if (!empty($mats)): ?>
            <div class="table-responsive">
                <table class="table mb-0 small">
                    <thead class="table-light">
                        <tr><th>Descripcion</th><th>N Parte</th><th>Cant.</th><th>Costo Unit.</th><th>Costo Total</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($mats as $m): ?>
                    <tr>
                        <td><?= h($m['descripcion']) ?></td>
                        <td class="font-monospace text-muted"><?= h($m['numero_parte'] ?? '-') ?></td>
                        <td><?= numero($m['cantidad'], 1) ?></td>
                        <td><?= moneda($m['costo_unitario']) ?></td>
                        <td class="fw-semibold"><?= moneda($m['costo_total']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr class="table-light fw-bold">
                        <td colspan="4" class="text-end">Total materiales:</td>
                        <td><?= moneda(array_sum(array_column($mats, 'costo_total'))) ?></td>
                    </tr>
                    </tbody>
                </table>
            </div>
            <?php else: ?>
            <div class="text-center text-muted py-3 small">Aun no se registran materiales consumidos.</div>
            <?php endif; ?>

            <?php if (!empty($reservadosOt)): ?>
            <div class="p-3 border-top">
                <div class="fw-semibold small mb-2 text-info">
                    <i class="bi bi-bookmark-check me-1"></i>Repuestos reservados para esta OT
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0 small">
                        <thead class="table-light">
                            <tr><th>N Parte</th><th>Repuesto</th><th class="text-end">Reservado</th></tr>
                        </thead>
                        <tbody>
                        <?php foreach ($reservadosOt as $res): ?>
                        <tr>
                            <td class="font-monospace text-muted"><?= h($res['numero_parte']) ?></td>
                            <td><?= h($res['nombre']) ?></td>
                            <td class="text-end fw-semibold text-info"><?= numero($res['reservado'], 1) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

            <?php if (esMecanico()): ?>
            <div class="p-3 border-top">
                <div class="fw-semibold small mb-2">Reservar repuesto para la OT</div>
                <form method="POST" class="mb-3">
                    <?= csrfField() ?>
                    <div class="row g-2">
                        <div class="col-md-8">
                            <select name="repuesto_id" class="form-select form-select-sm">
                                <option value="">- Seleccionar repuesto -</option>
                                <?php foreach ($repuestos as $r): ?>
                                <?php $disponibleRep = max(0, (float)$r['stock_actual'] - (float)$r['reservado']); ?>
                                <option value="<?= $r['id'] ?>">
                                    <?= h($r['numero_parte']) ?> - <?= h($r['nombre']) ?> (<?= numero($disponibleRep, 1) ?> disp.)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="number" name="cantidad" class="form-control form-control-sm" placeholder="Cant." step="0.1" min="0.1" value="1" required>
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-sm btn-outline-info w-100" type="submit" name="accion" value="reservar_material">Reservar</button>
                        </div>
                    </div>
                </form>

                <div class="fw-semibold small mb-2">+ Agregar material consumido</div>
                <form method="POST">
                    <?= csrfField() ?>
                    <div class="row g-2">
                        <div class="col-md-4">
                            <select name="repuesto_id" class="form-select form-select-sm" id="selRepuesto" onchange="autoFillMaterial(this)">
                                <option value="">- Del inventario (opcional) -</option>
                                <?php foreach ($repuestos as $r): ?>
                                <?php $disponibleRep = max(0, (float)$r['stock_actual'] - (float)$r['reservado']); ?>
                                <option value="<?= $r['id'] ?>" data-nombre="<?= h($r['nombre']) ?>" data-costo="<?= $r['costo_unitario'] ?>">
                                    <?= h($r['numero_parte']) ?> - <?= h($r['nombre']) ?> (<?= numero($disponibleRep, 1) ?> disp.)
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <input type="text" name="descripcion" id="inputDescMat" class="form-control form-control-sm" placeholder="Descripcion *" required>
                        </div>
                        <div class="col-md-1">
                            <input type="number" name="cantidad" class="form-control form-control-sm" placeholder="Cant." step="0.1" min="0.1" value="1" required>
                        </div>
                        <div class="col-md-2">
                            <input type="number" name="costo_unitario" id="inputCostoMat" class="form-control form-control-sm" placeholder="Costo unit." step="0.01" min="0">
                        </div>
                        <div class="col-md-1">
                            <button class="btn btn-sm btn-success w-100" type="submit" name="accion" value="agregar_material">+</button>
                        </div>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        </div>

        <?php if (esMecanico()): ?>
        <div class="card-sim p-3">
            <h6 class="fw-bold mb-3"><i class="bi bi-clock me-2"></i>Registro de horas y analisis</h6>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="accion" value="guardar_horas">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Horas reales</label>
                        <input type="number" name="horas_reales" class="form-control form-control-sm" step="0.5" min="0"
                               value="<?= h($ot['horas_reales'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Horas inactividad eq.</label>
                        <input type="number" name="horas_inactividad" class="form-control form-control-sm" step="0.5" min="0"
                               value="<?= h($ot['horas_inactividad'] ?? '') ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">Costo mano de obra $</label>
                        <input type="number" name="costo_mano_obra" class="form-control form-control-sm" step="0.01" min="0"
                               value="<?= h($ot['costo_mano_obra'] ?? '0') ?>">
                    </div>
                </div>
                <div class="row g-3 mt-1">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Causa raiz</label>
                        <textarea name="causa_raiz" class="form-control form-control-sm" rows="2"><?= h($ot['causa_raiz'] ?? '') ?></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Notas</label>
                        <textarea name="notas" class="form-control form-control-sm" rows="2"><?= h($ot['notas'] ?? '') ?></textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary btn-sm mt-3">
                    <i class="bi bi-save me-1"></i>Guardar
                </button>
            </form>
        </div>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <div class="card-sim p-3 mb-3">
            <h6 class="fw-bold mb-3">Informacion general</h6>
            <dl class="row g-1 mb-0 small">
                <dt class="col-5 text-muted">Creado por</dt>
                <dd class="col-7"><?= h($ot['creado_nombre'] ?? '-') ?></dd>
                <dt class="col-5 text-muted">Asignado a</dt>
                <dd class="col-7 fw-semibold"><?= h($ot['asignado_nombre'] ?? 'Sin asignar') ?></dd>
                <dt class="col-5 text-muted">Programado</dt>
                <dd class="col-7"><?= fechaHora($ot['programado_en']) ?></dd>
                <dt class="col-5 text-muted">Iniciado</dt>
                <dd class="col-7"><?= fechaHora($ot['iniciado_en']) ?></dd>
                <dt class="col-5 text-muted">Completado</dt>
                <dd class="col-7"><?= fechaHora($ot['completado_en']) ?></dd>
                <dt class="col-5 text-muted">Horas estimadas</dt>
                <dd class="col-7"><?= $ot['horas_estimadas'] ? numero($ot['horas_estimadas'], 1) . 'h' : '-' ?></dd>
                <dt class="col-5 text-muted">Horas reales</dt>
                <dd class="col-7"><?= $ot['horas_reales'] ? numero($ot['horas_reales'], 1) . 'h' : '-' ?></dd>
            </dl>
        </div>

        <div class="card-sim p-3 mb-3">
            <h6 class="fw-bold mb-3">Costos</h6>
            <div class="d-flex justify-content-between small py-1 border-bottom">
                <span class="text-muted">Mano de obra</span>
                <span><?= moneda($ot['costo_mano_obra'] ?? 0) ?></span>
            </div>
            <div class="d-flex justify-content-between small py-1 border-bottom">
                <span class="text-muted">Materiales</span>
                <span><?= moneda($ot['costo_materiales'] ?? 0) ?></span>
            </div>
            <div class="d-flex justify-content-between fw-bold py-1">
                <span>Total</span>
                <span class="text-primary"><?= moneda($ot['costo_total'] ?? 0) ?></span>
            </div>
        </div>

        <div class="card-sim p-3">
            <div class="text-muted small mb-1">Creado</div>
            <div class="small"><?= fechaHora($ot['creado_en']) ?></div>
            <div class="text-muted small mb-1 mt-2">Ultima actualizacion</div>
            <div class="small"><?= fechaHora($ot['actualizado_en']) ?></div>
        </div>
    </div>
</div>

<?php
$extraJs = <<<JS
<script>
function autoFillMaterial(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (opt.value) {
        document.getElementById('inputDescMat').value = opt.dataset.nombre || '';
        document.getElementById('inputCostoMat').value = opt.dataset.costo || '';
    }
}
</script>
JS;
include __DIR__ . '/../includes/footer.php';
?>
