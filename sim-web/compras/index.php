<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('compras.ver', '../dashboard.php');

$pageTitle = 'Compras';
$tab = $_GET['tab'] ?? 'solicitudes';

// ─── Manejar POST ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    $accion = $_POST['accion'] ?? '';
    $permisosAccion = [
        'nueva_solicitud' => 'compras.solicitar',
        'aprobar_solicitud' => 'compras.aprobar',
        'rechazar_solicitud' => 'compras.aprobar',
        'nueva_oc' => 'compras.emitir_oc',
        'recibir_oc' => 'compras.recibir',
    ];

    if (isset($permisosAccion[$accion]) && !puede($permisosAccion[$accion])) {
        flash('danger', 'No tienes permiso para ejecutar esa accion en compras.');
        $tabRedireccion = in_array($accion, ['nueva_oc', 'recibir_oc'], true) ? 'ordenes' : 'solicitudes';
        header('Location: index.php?tab=' . urlencode($tabRedireccion));
        exit;
    }

    if ($accion === 'nueva_solicitud') {
        // Generar código SC-XXXX
        $ultimo = db()->query("SELECT MAX(CAST(SUBSTRING(codigo,4) AS UNSIGNED)) FROM solicitudes_compra WHERE codigo LIKE 'SC-%'")->fetchColumn();
        $codigo = 'SC-' . str_pad(($ultimo ?? 0) + 1, 4, '0', STR_PAD_LEFT);

        db()->prepare("
            INSERT INTO solicitudes_compra (codigo, solicitado_por_id, estado, prioridad, notas, necesario_para, creado_en, actualizado_en)
            VALUES (?,?,'PENDIENTE',?,?,?,NOW(),NOW())
        ")->execute([$codigo, $_SESSION['usuario_id'], $_POST['prioridad'] ?? 'MEDIA', trim($_POST['notas'] ?? '') ?: null, $_POST['necesario_para'] ?: null]);

        $solId = db()->lastInsertId();

        // Items
        $descrips  = $_POST['items_descripcion'] ?? [];
        $cantidades = $_POST['items_cantidad'] ?? [];
        $costos    = $_POST['items_costo'] ?? [];
        $repIds    = $_POST['items_repuesto_id'] ?? [];

        foreach ($descrips as $i => $desc) {
            $desc = trim($desc);
            $cant = (float)($cantidades[$i] ?? 0);
            if ($desc && $cant > 0) {
                db()->prepare("
                    INSERT INTO items_solicitud_compra (solicitud_id, repuesto_id, descripcion, cantidad, costo_estimado)
                    VALUES (?,?,?,?,?)
                ")->execute([$solId, (int)($repIds[$i] ?? 0) ?: null, $desc, $cant, (float)($costos[$i] ?? 0) ?: null]);
            }
        }
        flash('success', "Solicitud {$codigo} creada.");
        header('Location: index.php?tab=solicitudes'); exit;
    }

    if ($accion === 'aprobar_solicitud' || $accion === 'rechazar_solicitud') {
        $solId  = (int)($_POST['solicitud_id'] ?? 0);
        $estado = $accion === 'aprobar_solicitud' ? 'APROBADA' : 'RECHAZADA';
        db()->prepare("UPDATE solicitudes_compra SET estado=?, aprobado_por_id=?, aprobado_en=NOW(), actualizado_en=NOW() WHERE id=?")
           ->execute([$estado, $_SESSION['usuario_id'], $solId]);
        flash('success', 'Solicitud ' . ($estado === 'APROBADA' ? 'aprobada' : 'rechazada') . '.');
        header('Location: index.php?tab=solicitudes'); exit;
    }

    if ($accion === 'nueva_oc') {
        $ultimo = db()->query("SELECT MAX(CAST(SUBSTRING(codigo,4) AS UNSIGNED)) FROM ordenes_compra WHERE codigo LIKE 'OC-%'")->fetchColumn();
        $codigo = 'OC-' . str_pad(($ultimo ?? 0) + 1, 4, '0', STR_PAD_LEFT);
        $solId  = (int)($_POST['solicitud_id'] ?? 0) ?: null;
        $provId = (int)($_POST['proveedor_id'] ?? 0) ?: null;

        db()->prepare("
            INSERT INTO ordenes_compra (codigo, solicitud_id, proveedor_id, creado_por_id, estado, notas, fecha_entrega, creado_en, actualizado_en)
            VALUES (?,?,?,?,'PENDIENTE',?,?,NOW(),NOW())
        ")->execute([$codigo, $solId, $provId, $_SESSION['usuario_id'], trim($_POST['notas'] ?? '') ?: null, $_POST['fecha_entrega'] ?: null]);

        $ocId = db()->lastInsertId();
        $total = 0;

        $descrips   = $_POST['items_descripcion'] ?? [];
        $cantidades  = $_POST['items_cantidad'] ?? [];
        $precios    = $_POST['items_precio'] ?? [];
        $repIds     = $_POST['items_repuesto_id'] ?? [];

        foreach ($descrips as $i => $desc) {
            $desc = trim($desc);
            $cant = (float)($cantidades[$i] ?? 0);
            $precio = (float)($precios[$i] ?? 0);
            if ($desc && $cant > 0) {
                $precioTotal = $cant * $precio;
                $total += $precioTotal;
                db()->prepare("
                    INSERT INTO items_orden_compra (orden_id, repuesto_id, descripcion, cantidad, precio_unitario, precio_total)
                    VALUES (?,?,?,?,?,?)
                ")->execute([$ocId, (int)($repIds[$i] ?? 0) ?: null, $desc, $cant, $precio, $precioTotal]);
            }
        }
        db()->prepare("UPDATE ordenes_compra SET total=?, subtotal=? WHERE id=?")->execute([$total, $total, $ocId]);

        if ($solId) {
            db()->prepare("UPDATE solicitudes_compra SET estado='EN_COMPRA', actualizado_en=NOW() WHERE id=?")
                ->execute([$solId]);
        }

        flash('success', "Orden de Compra {$codigo} creada.");
        header('Location: index.php?tab=ordenes'); exit;
    }

    if ($accion === 'recibir_oc') {
        $ocId = (int)($_POST['oc_id'] ?? 0);

        try {
            db()->beginTransaction();
            $items = db()->prepare("SELECT * FROM items_orden_compra WHERE orden_id=?");
            $items->execute([$ocId]);

            foreach ($items->fetchAll() as $item) {
                if (!$item['repuesto_id']) {
                    continue;
                }

                registrarMovimientoInventario(
                    (int)$item['repuesto_id'],
                    'INGRESO',
                    (float)$item['cantidad'],
                    $item['precio_unitario'] !== null ? (float)$item['precio_unitario'] : null,
                    'Recepcion de orden de compra',
                    (int)$_SESSION['usuario_id'],
                    1,
                    'ORDEN_COMPRA',
                    $ocId
                );

                db()->prepare("UPDATE items_orden_compra SET cantidad_recibida=? WHERE id=?")
                    ->execute([$item['cantidad'], $item['id']]);
            }

            db()->prepare("UPDATE ordenes_compra SET estado='RECIBIDA', recibido_en=NOW(), actualizado_en=NOW() WHERE id=?")
                ->execute([$ocId]);

            $solicitudId = db()->prepare("SELECT solicitud_id FROM ordenes_compra WHERE id=?");
            $solicitudId->execute([$ocId]);
            $solicitudRelacionada = (int)($solicitudId->fetchColumn() ?? 0);

            if ($solicitudRelacionada > 0) {
                db()->prepare("UPDATE solicitudes_compra SET estado='RECIBIDA', actualizado_en=NOW() WHERE id=?")
                    ->execute([$solicitudRelacionada]);
            }

            db()->commit();

            flash('success', 'Orden de compra marcada como recibida. Inventario actualizado.');
        } catch (Throwable $e) {
            if (db()->inTransaction()) {
                db()->rollBack();
            }
            flash('danger', 'No se pudo recibir la orden: ' . $e->getMessage());
        }

        header('Location: index.php?tab=ordenes'); exit;
    }

    header('Location: index.php?tab=' . urlencode($tab)); exit;
}

// ─── Datos Solicitudes ────────────────────────────────────────────────────────
$solicitudes = db()->query("
    SELECT sc.*, u.nombre AS solicitado_nombre, ua.nombre AS aprobado_nombre,
           (SELECT COUNT(*) FROM items_solicitud_compra WHERE solicitud_id=sc.id) AS items
    FROM solicitudes_compra sc
    LEFT JOIN usuarios u  ON u.id  = sc.solicitado_por_id
    LEFT JOIN usuarios ua ON ua.id = sc.aprobado_por_id
    ORDER BY sc.creado_en DESC LIMIT 50
")->fetchAll();

// ─── Datos Órdenes de Compra ───────────────────────────────────────────────────
$ordenesCompra = db()->query("
    SELECT oc.*, p.nombre AS proveedor_nombre, u.nombre AS creado_nombre,
           (SELECT COUNT(*) FROM items_orden_compra WHERE orden_id=oc.id) AS items
    FROM ordenes_compra oc
    LEFT JOIN proveedores p ON p.id = oc.proveedor_id
    LEFT JOIN usuarios u    ON u.id = oc.creado_por_id
    ORDER BY oc.creado_en DESC LIMIT 50
")->fetchAll();

// Stats
$statsSol = db()->query("SELECT SUM(estado='PENDIENTE') AS pendientes, SUM(estado='APROBADA') AS aprobadas FROM solicitudes_compra")->fetch();
$statsOC  = db()->query("SELECT SUM(estado='PENDIENTE') AS pendientes, SUM(estado='RECIBIDA') AS recibidas FROM ordenes_compra")->fetch();

$repuestos  = db()->query("SELECT id, nombre, numero_parte, costo_unitario FROM repuestos ORDER BY nombre")->fetchAll();
$proveedores = db()->query("SELECT id, nombre FROM proveedores WHERE activo=1 ORDER BY nombre")->fetchAll();
$solicsPendAprobacion = db()->query("SELECT id, codigo FROM solicitudes_compra WHERE estado='APROBADA' ORDER BY codigo")->fetchAll();
$puedeSolicitar = puede('compras.solicitar');
$puedeAprobar = puede('compras.aprobar');
$puedeEmitirOc = puede('compras.emitir_oc');
$puedeRecibir = puede('compras.recibir');

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<!-- KPIs -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="kpi-card text-center">
        <div class="fw-bold fs-4 text-warning"><?= $statsSol['pendientes'] ?></div>
        <div class="text-muted small">Solicitudes Pendientes</div>
    </div></div>
    <div class="col-6 col-md-3"><div class="kpi-card text-center">
        <div class="fw-bold fs-4 text-success"><?= $statsSol['aprobadas'] ?></div>
        <div class="text-muted small">Solicitudes Aprobadas</div>
    </div></div>
    <div class="col-6 col-md-3"><div class="kpi-card text-center">
        <div class="fw-bold fs-4 text-primary"><?= $statsOC['pendientes'] ?></div>
        <div class="text-muted small">OC Pendientes</div>
    </div></div>
    <div class="col-6 col-md-3"><div class="kpi-card text-center">
        <div class="fw-bold fs-4 text-secondary"><?= $statsOC['recibidas'] ?></div>
        <div class="text-muted small">OC Recibidas</div>
    </div></div>
</div>

<!-- Tabs -->
<div class="d-flex gap-2 mb-3 border-bottom">
    <a href="?tab=solicitudes" class="btn btn-sm <?= $tab==='solicitudes'?'btn-primary':'btn-outline-secondary' ?>">
        <i class="bi bi-clipboard me-1"></i>Solicitudes de Compra
    </a>
    <a href="?tab=ordenes" class="btn btn-sm <?= $tab==='ordenes'?'btn-primary':'btn-outline-secondary' ?>">
        <i class="bi bi-file-earmark-text me-1"></i>Órdenes de Compra
    </a>
</div>

<?php if($tab === 'solicitudes'): ?>
<!-- ─── SOLICITUDES DE COMPRA ─────────────────────────────────────────────── -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="fw-bold mb-0">Solicitudes de Compra</h6>
    <?php if ($puedeSolicitar): ?>
    <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#modalNuevaSolicitud">
        <i class="bi bi-plus-circle me-1"></i>Nueva Solicitud
    </button>
    <?php else: ?>
    <span class="text-muted small">Solo consulta disponible para tu rol.</span>
    <?php endif; ?>
</div>

<div class="card-sim">
    <div class="table-responsive">
        <table class="table mb-0 small">
            <thead class="table-light">
                <tr><th>Código</th><th>Solicitado por</th><th>Items</th><th>Prioridad</th><th>Necesario para</th><th>Estado</th><th>Fecha</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach($solicitudes as $sc): ?>
            <tr>
                <td class="font-monospace"><?= h($sc['codigo']) ?></td>
                <td><?= h($sc['solicitado_nombre'] ?? '—') ?></td>
                <td class="text-center"><?= $sc['items'] ?></td>
                <td><?= badgePrioridad($sc['prioridad']) ?></td>
                <td><?= $sc['necesario_para'] ? fechaCorta($sc['necesario_para']) : '—' ?></td>
                <td>
                    <?php
                    $col = ['PENDIENTE'=>'warning','APROBADA'=>'success','RECHAZADA'=>'danger','EN_COMPRA'=>'primary','RECIBIDA'=>'secondary','CANCELADA'=>'dark'];
                    echo "<span class='badge bg-".($col[$sc['estado']]??'secondary')."'>".h(str_replace('_',' ',$sc['estado']))."</span>";
                    ?>
                </td>
                <td><?= fechaCorta($sc['creado_en']) ?></td>
                <td>
                    <?php if($sc['estado'] === 'PENDIENTE' && $puedeAprobar): ?>
                    <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="accion" value="aprobar_solicitud">
                        <input type="hidden" name="solicitud_id" value="<?= $sc['id'] ?>">
                        <button class="btn btn-sm btn-outline-success" onclick="return confirm('¿Aprobar solicitud?')">
                            <i class="bi bi-check"></i>
                        </button>
                    </form>
                    <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="accion" value="rechazar_solicitud">
                        <input type="hidden" name="solicitud_id" value="<?= $sc['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger" onclick="return confirm('¿Rechazar solicitud?')">
                            <i class="bi bi-x"></i>
                        </button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($solicitudes)): ?>
            <tr><td colspan="8" class="text-center py-5 text-muted">Sin solicitudes</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php else: ?>
<!-- ─── ÓRDENES DE COMPRA ────────────────────────────────────────────────── -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="fw-bold mb-0">Órdenes de Compra</h6>
    <?php if($puedeEmitirOc): ?>
    <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalNuevaOC">
        <i class="bi bi-plus-circle me-1"></i>Nueva OC
    </button>
    <?php else: ?>
    <span class="text-muted small">No tienes permiso para emitir ordenes de compra.</span>
    <?php endif; ?>
</div>

<div class="card-sim">
    <div class="table-responsive">
        <table class="table mb-0 small">
            <thead class="table-light">
                <tr><th>Código</th><th>Proveedor</th><th>Items</th><th>Total</th><th>Entrega</th><th>Estado</th><th>Creado</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach($ordenesCompra as $oc): ?>
            <tr>
                <td class="font-monospace"><?= h($oc['codigo']) ?></td>
                <td><?= h($oc['proveedor_nombre'] ?? '—') ?></td>
                <td class="text-center"><?= $oc['items'] ?></td>
                <td class="fw-semibold"><?= moneda($oc['total']) ?></td>
                <td><?= $oc['fecha_entrega'] ? fechaCorta($oc['fecha_entrega']) : '—' ?></td>
                <td>
                    <?php
                    $col = ['PENDIENTE'=>'secondary','ENVIADA'=>'info','CONFIRMADA'=>'primary','RECIBIDA_PARCIAL'=>'warning','RECIBIDA'=>'success','CANCELADA'=>'danger'];
                    echo "<span class='badge bg-".($col[$oc['estado']]??'secondary')."'>".h(str_replace('_',' ',$oc['estado']))."</span>";
                    ?>
                </td>
                <td><?= fechaCorta($oc['creado_en']) ?></td>
                <td>
                    <?php if(!in_array($oc['estado'],['RECIBIDA','CANCELADA']) && $puedeRecibir): ?>
                    <form method="POST" class="d-inline">
                        <?= csrfField() ?>
                        <input type="hidden" name="accion" value="recibir_oc">
                        <input type="hidden" name="oc_id" value="<?= $oc['id'] ?>">
                        <button class="btn btn-sm btn-outline-success" onclick="return confirm('¿Marcar como recibida? Esto actualizará el inventario.')">
                            <i class="bi bi-box-seam me-1"></i>Recibida
                        </button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($ordenesCompra)): ?>
            <tr><td colspan="8" class="text-center py-5 text-muted">Sin órdenes de compra</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php if ($puedeSolicitar): ?>
<!-- Modal Nueva Solicitud -->
<div class="modal fade" id="modalNuevaSolicitud" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-clipboard me-2"></i>Nueva Solicitud de Compra</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="accion" value="nueva_solicitud">
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Prioridad</label>
                            <select name="prioridad" class="form-select form-select-sm">
                                <?php foreach(['BAJA','MEDIA','ALTA','URGENTE'] as $p): ?>
                                <option value="<?= $p ?>" <?= $p==='MEDIA'?'selected':'' ?>><?= $p ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Necesario para</label>
                            <input type="date" name="necesario_para" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Notas</label>
                            <textarea name="notas" class="form-control form-control-sm" rows="2"></textarea>
                        </div>
                    </div>

                    <h6 class="fw-semibold mb-2">Items a solicitar</h6>
                    <div id="itemsSolicitud">
                        <?php for($i=0;$i<3;$i++): ?>
                        <div class="row g-2 mb-2 item-row">
                            <div class="col-md-5">
                                <input type="text" name="items_descripcion[]" class="form-control form-control-sm" placeholder="Descripción del item">
                            </div>
                            <div class="col-md-2">
                                <input type="number" name="items_cantidad[]" class="form-control form-control-sm" placeholder="Cant." step="0.01" min="0">
                            </div>
                            <div class="col-md-3">
                                <input type="number" name="items_costo[]" class="form-control form-control-sm" placeholder="Costo est." step="0.01" min="0">
                            </div>
                            <div class="col-md-2">
                                <select name="items_repuesto_id[]" class="form-select form-select-sm">
                                    <option value="">Del inventario</option>
                                    <?php foreach($repuestos as $r): ?>
                                    <option value="<?= $r['id'] ?>"><?= h($r['numero_parte']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="agregarItem('itemsSolicitud','solicitud')">
                        <i class="bi bi-plus me-1"></i>Agregar fila
                    </button>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning btn-sm">Crear Solicitud</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($puedeEmitirOc): ?>
<!-- Modal Nueva OC -->
<div class="modal fade" id="modalNuevaOC" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold"><i class="bi bi-file-earmark-text me-2"></i>Nueva Orden de Compra</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="accion" value="nueva_oc">
                <div class="modal-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Proveedor</label>
                            <select name="proveedor_id" class="form-select form-select-sm">
                                <option value="">— Seleccionar —</option>
                                <?php foreach($proveedores as $p): ?>
                                <option value="<?= $p['id'] ?>"><?= h($p['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Solicitud origen (opcional)</label>
                            <select name="solicitud_id" class="form-select form-select-sm">
                                <option value="">— Sin solicitud —</option>
                                <?php foreach($solicsPendAprobacion as $s): ?>
                                <option value="<?= $s['id'] ?>"><?= h($s['codigo']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Fecha de Entrega</label>
                            <input type="date" name="fecha_entrega" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Notas</label>
                            <textarea name="notas" class="form-control form-control-sm" rows="2"></textarea>
                        </div>
                    </div>
                    <h6 class="fw-semibold mb-2">Items de la orden</h6>
                    <div id="itemsOC">
                        <?php for($i=0;$i<3;$i++): ?>
                        <div class="row g-2 mb-2">
                            <div class="col-md-4"><input type="text" name="items_descripcion[]" class="form-control form-control-sm" placeholder="Descripción"></div>
                            <div class="col-md-2"><input type="number" name="items_cantidad[]" class="form-control form-control-sm" placeholder="Cant." step="0.01" min="0"></div>
                            <div class="col-md-3"><input type="number" name="items_precio[]" class="form-control form-control-sm" placeholder="Precio unit." step="0.01" min="0"></div>
                            <div class="col-md-3">
                                <select name="items_repuesto_id[]" class="form-select form-select-sm">
                                    <option value="">Repuesto (opc)</option>
                                    <?php foreach($repuestos as $r): ?>
                                    <option value="<?= $r['id'] ?>"><?= h($r['numero_parte']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <?php endfor; ?>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="agregarItemOC()">
                        <i class="bi bi-plus me-1"></i>Agregar fila
                    </button>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm">Crear Orden de Compra</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
/*
$repuestosJson = json_encode(array_map(fn($r) => ['id'=>$r['id'],'text'=>$r['numero_parte'].' — '.$r['nombre']], $repuestos));
*/
$repuestosJson = json_encode(array_map(function ($r) {
    return ['id' => $r['id'], 'text' => $r['numero_parte'] . ' - ' . $r['nombre']];
}, $repuestos));
$extraJs = <<<JS
<script>
function agregarItem(containerId) {
    const cont = document.getElementById(containerId);
    const row = document.createElement('div');
    row.className = 'row g-2 mb-2 item-row';
    row.innerHTML = `
        <div class="col-md-5"><input type="text" name="items_descripcion[]" class="form-control form-control-sm" placeholder="Descripción del item"></div>
        <div class="col-md-2"><input type="number" name="items_cantidad[]" class="form-control form-control-sm" placeholder="Cant." step="0.01" min="0"></div>
        <div class="col-md-3"><input type="number" name="items_costo[]" class="form-control form-control-sm" placeholder="Costo est." step="0.01" min="0"></div>
        <div class="col-md-2"><select name="items_repuesto_id[]" class="form-select form-select-sm"><option value="">Del inventario</option></select></div>
    `;
    cont.appendChild(row);
}
function agregarItemOC() {
    const cont = document.getElementById('itemsOC');
    const row = document.createElement('div');
    row.className = 'row g-2 mb-2';
    row.innerHTML = `
        <div class="col-md-4"><input type="text" name="items_descripcion[]" class="form-control form-control-sm" placeholder="Descripción"></div>
        <div class="col-md-2"><input type="number" name="items_cantidad[]" class="form-control form-control-sm" placeholder="Cant." step="0.01" min="0"></div>
        <div class="col-md-3"><input type="number" name="items_precio[]" class="form-control form-control-sm" placeholder="Precio unit." step="0.01" min="0"></div>
        <div class="col-md-3"><select name="items_repuesto_id[]" class="form-select form-select-sm"><option value="">Repuesto (opc)</option></select></div>
    `;
    cont.appendChild(row);
}
</script>
JS;
include __DIR__ . '/../includes/footer.php';
?>
