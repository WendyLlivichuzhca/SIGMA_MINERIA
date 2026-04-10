<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('inventario.ver', 'index.php');

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header('Location: index.php'); exit; }

$repuesto = db()->prepare("
    SELECT r.*, p.nombre AS proveedor_nombre, COALESCE(i.reservado, 0) AS reservado
    FROM repuestos r
    LEFT JOIN proveedores p ON p.id = r.proveedor_id
    LEFT JOIN inventario i ON i.repuesto_id = r.id AND i.bodega_id = 1
    WHERE r.id = ?
");
$repuesto->execute([$id]);
$rep = $repuesto->fetch();
if (!$rep) { flash('danger','Repuesto no encontrado.'); header('Location: index.php'); exit; }

// Últimos 20 movimientos
$movs = db()->prepare("
    SELECT mi.*, u.nombre AS usuario_nombre
    FROM movimientos_inventario mi
    LEFT JOIN usuarios u ON u.id = mi.usuario_id
    WHERE mi.repuesto_id = ?
    ORDER BY mi.creado_en DESC LIMIT 20
");
$movs->execute([$id]);
$movimientos = $movs->fetchAll();

$stockActual = (float)$rep['stock_actual'];
$stockReservado = (float)$rep['reservado'];
$stockDisponible = max(0, $stockActual - $stockReservado);
$estStock = estadoStock($stockDisponible, (float)$rep['stock_minimo'], (float)$rep['stock_maximo']);

$pageTitle = 'Repuesto: ' . h($rep['nombre']);
include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <a href="index.php" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Volver al Inventario
    </a>
    <div class="d-flex gap-2">
        <a href="movimiento.php?id=<?= $id ?>&tipo=INGRESO" class="btn btn-sm btn-success">
            <i class="bi bi-plus-lg me-1"></i>Registrar Ingreso
        </a>
        <a href="movimiento.php?id=<?= $id ?>&tipo=EGRESO" class="btn btn-sm btn-outline-danger">
            <i class="bi bi-dash-lg me-1"></i>Registrar Egreso
        </a>
        <a href="movimiento.php?id=<?= $id ?>&tipo=RESERVA" class="btn btn-sm btn-outline-info">
            <i class="bi bi-bookmark-plus me-1"></i>Reservar
        </a>
        <a href="movimiento.php?id=<?= $id ?>&tipo=LIBERACION" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-bookmark-x me-1"></i>Liberar
        </a>
        <?php if(esSupervisor()): ?>
        <a href="nuevo.php?id=<?= $id ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-pencil me-1"></i>Editar
        </a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-md-8">
        <!-- Info del repuesto -->
        <div class="card-sim p-4 mb-3">
            <div class="d-flex justify-content-between align-items-start mb-3">
                <div>
                    <h5 class="fw-bold mb-1"><?= h($rep['nombre']) ?></h5>
                    <span class="font-monospace text-muted"><?= h($rep['numero_parte']) ?></span>
                    <?php if($rep['codigo_barras']): ?>
                    <span class="text-muted ms-2">| Cód. barras: <?= h($rep['codigo_barras']) ?></span>
                    <?php endif; ?>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <?= badgeStock($estStock) ?>
                    <?php if($rep['critico']): ?><span class="badge bg-danger">CRÍTICO</span><?php endif; ?>
                </div>
            </div>

            <?php if($rep['descripcion']): ?>
            <p class="text-muted mb-3"><?= h($rep['descripcion']) ?></p>
            <?php endif; ?>

            <div class="row g-3">
                <div class="col-6 col-md-3 text-center">
                    <div class="fw-bold fs-3 <?= $estStock==='AGOTADO'?'text-danger':($estStock==='CRITICO'?'text-warning':'text-success') ?>">
                        <?= numero($stockActual,1) ?>
                    </div>
                    <div class="text-muted small">Stock Actual</div>
                    <div class="text-muted" style="font-size:.72rem"><?= h($rep['unidad_medida']) ?></div>
                </div>
                <div class="col-6 col-md-3 text-center">
                    <div class="fw-bold fs-4 text-info"><?= numero($stockReservado,1) ?></div>
                    <div class="text-muted small">Stock Mínimo</div>
                </div>
                <div class="col-6 col-md-3 text-center">
                    <div class="fw-bold fs-4 text-primary"><?= numero($stockDisponible,1) ?></div>
                    <div class="text-muted small">Stock Máximo</div>
                </div>
                <div class="col-6 col-md-3 text-center">
                    <div class="fw-bold fs-4 text-primary"><?= moneda($rep['costo_unitario']) ?></div>
                    <div class="text-muted small">Costo Unitario</div>
                </div>
            </div>

            <!-- Barra de stock -->
            <?php if($rep['stock_maximo'] > 0): ?>
            <div class="mt-3">
                <?php $pct = min(100, round(($stockDisponible / $rep['stock_maximo']) * 100)); ?>
                <div class="d-flex justify-content-between small text-muted mb-1">
                    <span>0</span><span>Mín: <?= numero($rep['stock_minimo'],0) ?></span><span>Máx: <?= numero($rep['stock_maximo'],0) ?></span>
                </div>
                <div class="progress" style="height:10px">
                    <div class="progress-bar <?= $estStock==='AGOTADO'?'bg-danger':($estStock==='CRITICO'?'bg-warning':($estStock==='BAJO'?'bg-info':'bg-success')) ?>"
                         style="width:<?= $pct ?>%"></div>
                </div>
            </div>
            <?php endif; ?>
        </div>

        <!-- Historial de movimientos -->
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom px-3 py-2">
                <i class="bi bi-arrow-left-right me-2"></i>Historial de Movimientos
            </div>
            <div class="table-responsive">
                <table class="table mb-0 small">
                    <thead class="table-light">
                        <tr><th>Fecha</th><th>Tipo</th><th>Cantidad</th><th>Saldo</th><th>Costo Unit.</th><th>Referencia</th><th>Usuario</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach($movimientos as $m): ?>
                    <tr>
                        <td><?= fechaHora($m['creado_en']) ?></td>
                        <td>
                            <?php
                            $tipoColor = ['INGRESO'=>'success','EGRESO'=>'danger','AJUSTE'=>'warning','RESERVA'=>'info','LIBERACION'=>'secondary'];
                            $tc = $tipoColor[$m['tipo']] ?? 'secondary';
                            ?>
                            <span class="badge bg-<?= $tc ?>"><?= h($m['tipo']) ?></span>
                        </td>
                        <td>
                            <span class="fw-semibold <?= in_array($m['tipo'],['INGRESO','LIBERACION'])?'text-success':'text-danger' ?>">
                                <?= in_array($m['tipo'],['INGRESO','LIBERACION'])?'+':'-' ?><?= numero($m['cantidad'],1) ?>
                            </span>
                        </td>
                        <td><?= $m['saldo'] !== null ? numero($m['saldo'],1) : '—' ?></td>
                        <td><?= $m['costo_unitario'] ? moneda($m['costo_unitario']) : '—' ?></td>
                        <td class="text-muted"><?= h($m['tipo_referencia'] ?? '') ?> <?= $m['referencia_id'] ? '#'.$m['referencia_id'] : '' ?></td>
                        <td><?= h($m['usuario_nombre'] ?? '—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($movimientos)): ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">Sin movimientos registrados</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Lateral -->
    <div class="col-md-4">
        <div class="card-sim p-3 mb-3">
            <h6 class="fw-bold mb-3">Datos del Repuesto</h6>
            <dl class="row g-1 mb-0 small">
                <dt class="col-5 text-muted">Categoría</dt>
                <dd class="col-7"><?= h($rep['categoria'] ?? '—') ?></dd>
                <dt class="col-5 text-muted">Marca</dt>
                <dd class="col-7"><?= h($rep['marca'] ?? '—') ?></dd>
                <dt class="col-5 text-muted">Proveedor</dt>
                <dd class="col-7"><?= h($rep['proveedor_nombre'] ?? '—') ?></dd>
                <dt class="col-5 text-muted">Estante</dt>
                <dd class="col-7"><?= h($rep['ubicacion_estante'] ?? '—') ?></dd>
                <dt class="col-5 text-muted">Unidad medida</dt>
                <dd class="col-7"><?= h($rep['unidad_medida']) ?></dd>
                <dt class="col-5 text-muted">Valor en stock</dt>
                <dd class="col-7 fw-semibold text-primary"><?= moneda($rep['stock_actual'] * $rep['costo_unitario']) ?></dd>
            </dl>
        </div>

        <?php if($stockDisponible <= $rep['stock_minimo']): ?>
        <div class="alert alert-<?= $stockDisponible <= 0 ? 'danger' : 'warning' ?>">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <strong><?= $stockDisponible <= 0 ? 'Stock agotado' : 'Stock bajo minimo' ?></strong>
            <div class="small mt-1">Se recomienda generar una solicitud de compra.</div>
            <a href="../compras/index.php?nuevo=1&repuesto_id=<?= $id ?>" class="btn btn-sm btn-<?= $stockDisponible <= 0 ? 'danger' : 'warning' ?> mt-2 w-100">
                Solicitar Compra
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
