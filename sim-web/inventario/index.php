<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('inventario.ver', '../dashboard.php');

$pageTitle = 'Inventario de Repuestos';

$buscar    = trim($_GET['buscar'] ?? '');
$estadoFlt = $_GET['estado'] ?? '';
$pagina    = max(1, (int)($_GET['pagina'] ?? 1));
$porPagina = 20;
$offset    = ($pagina - 1) * $porPagina;
$stockDisponibleExpr = "(r.stock_actual - COALESCE(i.reservado, 0))";

$where  = ["1 = 1"];
$params = [];

if ($buscar) {
    $where[] = "(r.nombre LIKE ? OR r.numero_parte LIKE ? OR r.codigo_barras LIKE ?)";
    $params  = array_merge($params, ["%$buscar%", "%$buscar%", "%$buscar%"]);
}

// Filtro por estado de stock
switch ($estadoFlt) {
    case 'agotado': $where[] = "$stockDisponibleExpr <= 0"; break;
    case 'critico': $where[] = "$stockDisponibleExpr > 0 AND $stockDisponibleExpr <= r.stock_minimo"; break;
    case 'bajo':    $where[] = "$stockDisponibleExpr > r.stock_minimo AND $stockDisponibleExpr <= r.stock_minimo * 1.5"; break;
    case 'normal':  $where[] = "$stockDisponibleExpr > r.stock_minimo * 1.5"; break;
}

$whereSQL = implode(' AND ', $where);

// Stats
$stats = db()->query("
    SELECT
        COUNT(*) AS total,
        SUM((r.stock_actual - COALESCE(i.reservado, 0)) <= 0) AS agotados,
        SUM((r.stock_actual - COALESCE(i.reservado, 0)) > 0 AND (r.stock_actual - COALESCE(i.reservado, 0)) <= r.stock_minimo) AS criticos,
        SUM((r.stock_actual - COALESCE(i.reservado, 0)) > r.stock_minimo AND (r.stock_actual - COALESCE(i.reservado, 0)) <= r.stock_minimo * 1.5) AS bajos,
        SUM((r.stock_actual - COALESCE(i.reservado, 0)) > r.stock_minimo * 1.5) AS normales
    FROM repuestos r
    LEFT JOIN inventario i ON i.repuesto_id = r.id AND i.bodega_id = 1
")->fetch();

$stmtCount = db()->prepare("SELECT COUNT(*) FROM repuestos r LEFT JOIN inventario i ON i.repuesto_id = r.id AND i.bodega_id = 1 WHERE $whereSQL");
$stmtCount->execute($params);
$total = (int)$stmtCount->fetchColumn();

$stmt = db()->prepare("
    SELECT r.id, r.numero_parte, r.codigo_barras, r.nombre, r.descripcion,
           r.marca, r.categoria, r.stock_actual, r.stock_minimo, r.stock_maximo,
           r.costo_unitario, r.unidad_medida, r.ubicacion_estante, r.critico,
           COALESCE(i.reservado, 0) AS reservado,
           (r.stock_actual - COALESCE(i.reservado, 0)) AS disponible,
           p.nombre AS proveedor
    FROM repuestos r
    LEFT JOIN inventario i ON i.repuesto_id = r.id AND i.bodega_id = 1
    LEFT JOIN proveedores p ON p.id = r.proveedor_id
    WHERE $whereSQL
    ORDER BY CASE WHEN $stockDisponibleExpr<=0 THEN 0
                  WHEN $stockDisponibleExpr<=r.stock_minimo THEN 1
                  ELSE 2 END, r.nombre
    LIMIT $porPagina OFFSET $offset
");
$stmt->execute($params);
$repuestos = $stmt->fetchAll();

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<!-- KPIs -->
<div class="row g-2 mb-3">
    <?php
    $filtros = [
        ''       => ['label'=>'Total',   'val'=>$stats['total'],    'color'=>'primary'],
        'normal' => ['label'=>'Normal',  'val'=>$stats['normales'], 'color'=>'success'],
        'bajo'   => ['label'=>'Bajo',    'val'=>$stats['bajos'],    'color'=>'info'],
        'critico'=> ['label'=>'Crítico', 'val'=>$stats['criticos'], 'color'=>'warning'],
        'agotado'=> ['label'=>'Agotado', 'val'=>$stats['agotados'], 'color'=>'danger'],
    ];
    foreach($filtros as $fKey => $fi):
    ?>
    <div class="col">
        <a href="?estado=<?= $fKey ?>" class="text-decoration-none">
            <div class="kpi-card text-center <?= $estadoFlt===$fKey?'border border-'.$fi['color']:'' ?>">
                <div class="fw-bold fs-4 text-<?= $fi['color'] ?>"><?= $fi['val'] ?></div>
                <div class="text-muted small"><?= $fi['label'] ?></div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<!-- Filtros -->
<div class="d-flex gap-2 mb-3">
    <form method="GET" class="d-flex gap-2 flex-grow-1">
        <input type="hidden" name="estado" value="<?= h($estadoFlt) ?>">
        <input type="text" name="buscar" class="form-control form-control-sm"
               placeholder="Nombre, N° parte, código barras..." value="<?= h($buscar) ?>">
        <button class="btn btn-sm btn-primary"><i class="bi bi-search"></i></button>
        <a href="index.php" class="btn btn-sm btn-outline-secondary">Limpiar</a>
    </form>
    <?php if(esSupervisor()): ?>
    <a href="nuevo.php" class="btn btn-sm btn-success"><i class="bi bi-plus-circle me-1"></i>Nuevo Repuesto</a>
    <?php endif; ?>
</div>

<!-- Tabla -->
<div class="card-sim">
    <div class="table-responsive">
        <table class="table mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>N° Parte</th><th>Nombre</th><th>Categoría</th>
                    <th>Estante</th><th>Stock Actual</th><th>Mínimo</th>
                    <th>Estado</th><th>Costo Unit.</th><th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($repuestos as $r):
                $estStock = estadoStock((float)$r['disponible'], (float)$r['stock_minimo'], (float)$r['stock_maximo']);
            ?>
            <tr class="<?= $estStock==='AGOTADO'?'table-danger':($estStock==='CRITICO'?'table-warning':'') ?>">
                <td class="font-monospace">
                    <?= h($r['numero_parte']) ?>
                    <?php if($r['critico']): ?><span class="badge bg-danger ms-1" style="font-size:.65rem">CRÍTICO</span><?php endif; ?>
                </td>
                <td>
                    <div class="fw-semibold"><?= h($r['nombre']) ?></div>
                    <div class="text-muted"><?= h(limitar($r['descripcion']??'', 30)) ?></div>
                    <?php if($r['marca']): ?><div class="text-muted" style="font-size:.75rem"><?= h($r['marca']) ?></div><?php endif; ?>
                </td>
                <td><?= h($r['categoria'] ?? '—') ?></td>
                <td>
                    <?= h($r['ubicacion_estante'] ?? '—') ?>
                </td>
                <td>
                    <span class="fw-bold"><?= numero($r['disponible']) ?></span>
                    <span class="text-muted ms-1"><?= h($r['unidad_medida']) ?></span>
                    <?php if((float)$r['reservado'] > 0): ?>
                    <div class="text-info" style="font-size:.75rem">Reservado: <?= numero($r['reservado']) ?></div>
                    <?php endif; ?>
                </td>
                <td class="text-muted"><?= numero($r['stock_minimo']) ?></td>
                <td><?= badgeStock($estStock) ?></td>
                <td><?= moneda($r['costo_unitario']) ?></td>
                <td>
                    <a href="detalle.php?id=<?= $r['id'] ?>" class="btn btn-sm btn-outline-primary" title="Ver detalle">
                        <i class="bi bi-eye"></i>
                    </a>
                    <a href="movimiento.php?id=<?= $r['id'] ?>&tipo=INGRESO" class="btn btn-sm btn-outline-success" title="Registrar ingreso">
                        <i class="bi bi-plus-lg"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($repuestos)): ?>
            <tr><td colspan="9" class="text-center py-5 text-muted">
                <i class="bi bi-boxes fs-2 d-block mb-2"></i>Sin repuestos registrados
            </td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php if($total > $porPagina): ?>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center px-3 py-2">
        <small class="text-muted"><?= $offset+1 ?>–<?= min($offset+$porPagina,$total) ?> de <?= $total ?></small>
        <?= paginacion($total, $porPagina, $pagina, "index.php?buscar=".urlencode($buscar)."&estado=".urlencode($estadoFlt)) ?>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
