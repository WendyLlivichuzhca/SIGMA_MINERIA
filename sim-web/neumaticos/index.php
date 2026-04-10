<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('neumaticos.ver', '../dashboard.php');

$pageTitle = 'Neumáticos';

// ─── POST actions ─────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'desmontar') {
        $asigId     = (int)($_POST['asignacion_id'] ?? 0);
        $horometro  = $_POST['horometro_remocion'] !== '' ? (float)$_POST['horometro_remocion'] : null;
        $fecha      = $_POST['fecha_remocion'] ?: date('Y-m-d');

        // Obtener neumatico_id antes de actualizar
        $asg = db()->prepare("SELECT neumatico_id FROM asignaciones_neumaticos WHERE id=?");
        $asg->execute([$asigId]);
        $asgRow = $asg->fetch();

        if ($asgRow) {
            db()->prepare("UPDATE asignaciones_neumaticos SET removido_en=?, horometro_remocion=? WHERE id=?")
               ->execute([$fecha, $horometro, $asigId]);
            db()->prepare("UPDATE neumaticos SET estado='DISPONIBLE' WHERE id=?")
               ->execute([$asgRow['neumatico_id']]);
            flash('success', 'Neumático desmontado correctamente.');
        }
    }

    header('Location: index.php'); exit;
}

// ─── Filtros ──────────────────────────────────────────────────────────────────
$estado = $_GET['estado'] ?? '';
$buscar = trim($_GET['buscar'] ?? '');

$where  = ['1=1'];
$params = [];

if ($estado) { $where[] = 'n.estado = ?'; $params[] = $estado; }
if ($buscar) {
    $where[] = '(n.numero_serie LIKE ? OR n.marca LIKE ? OR n.modelo LIKE ?)';
    $params  = array_merge($params, ["%$buscar%", "%$buscar%", "%$buscar%"]);
}

$neumaticos = db()->prepare("
    SELECT n.*,
           a.id           AS asig_id,
           a.posicion,
           a.instalado_en,
           a.horometro_instalacion,
           e.nombre       AS equipo_nombre,
           e.codigo_interno
    FROM neumaticos n
    LEFT JOIN asignaciones_neumaticos a ON a.neumatico_id = n.id AND a.removido_en IS NULL
    LEFT JOIN equipos e ON e.id = a.equipo_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY
        FIELD(n.estado, 'MONTADO','DISPONIBLE','REENCAUCHE','DESECHADO'),
        n.creado_en DESC
");
$neumaticos->execute($params);
$neumsData = $neumaticos->fetchAll();

// Stats
$statsQuery = db()->query("
    SELECT estado, COUNT(*) AS total FROM neumaticos GROUP BY estado
")->fetchAll(PDO::FETCH_KEY_PAIR);

$totalNeum       = array_sum($statsQuery);
$disponibles     = $statsQuery['DISPONIBLE']  ?? 0;
$montados        = $statsQuery['MONTADO']     ?? 0;
$reencauche      = $statsQuery['REENCAUCHE']  ?? 0;
$desechados      = $statsQuery['DESECHADO']   ?? 0;

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<!-- KPIs -->
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <i class="bi bi-circle text-secondary fs-4 mb-1 d-block"></i>
            <div class="fw-bold fs-5"><?= $totalNeum ?></div>
            <div class="text-muted" style="font-size:.72rem">Total Neumáticos</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <i class="bi bi-check-circle text-success fs-4 mb-1 d-block"></i>
            <div class="fw-bold fs-5 text-success"><?= $disponibles ?></div>
            <div class="text-muted" style="font-size:.72rem">Disponibles</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <i class="bi bi-truck text-primary fs-4 mb-1 d-block"></i>
            <div class="fw-bold fs-5 text-primary"><?= $montados ?></div>
            <div class="text-muted" style="font-size:.72rem">Montados</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <i class="bi bi-arrow-repeat text-warning fs-4 mb-1 d-block"></i>
            <div class="fw-bold fs-5 text-warning"><?= $reencauche ?></div>
            <div class="text-muted" style="font-size:.72rem">En Reencauche</div>
        </div>
    </div>
</div>

<!-- Filtros + acción -->
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
        <div>
            <label class="form-label small mb-1">Estado</label>
            <select name="estado" class="form-select form-select-sm" style="min-width:140px">
                <option value="">Todos</option>
                <?php foreach(['DISPONIBLE','MONTADO','REENCAUCHE','DESECHADO'] as $est): ?>
                <option value="<?= $est ?>" <?= $estado===$est?'selected':'' ?>><?= $est ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label small mb-1">Buscar</label>
            <input type="text" name="buscar" class="form-control form-control-sm"
                   placeholder="Serie, marca, modelo..." value="<?= h($buscar) ?>" style="min-width:200px">
        </div>
        <button class="btn btn-sm btn-primary align-self-end"><i class="bi bi-search"></i></button>
        <a href="index.php" class="btn btn-sm btn-outline-secondary align-self-end">Limpiar</a>
    </form>
    <div class="d-flex gap-2">
        <a href="montar.php" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-arrow-up-circle me-1"></i>Montar Neumático
        </a>
        <a href="form.php" class="btn btn-sm btn-success">
            <i class="bi bi-plus-circle me-1"></i>Nuevo Neumático
        </a>
    </div>
</div>

<!-- Tabla -->
<div class="card-sim">
    <div class="table-responsive">
        <table class="table mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Nº Serie</th>
                    <th>Marca / Modelo</th>
                    <th>Medida</th>
                    <th>Estado</th>
                    <th>Equipo / Posición</th>
                    <th>Horas Tot.</th>
                    <th>Km Tot.</th>
                    <th>Reencauches</th>
                    <th>F. Compra</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($neumsData as $n): ?>
            <?php
            $estadoColor = [
                'DISPONIBLE' => 'success',
                'MONTADO'    => 'primary',
                'REENCAUCHE' => 'warning',
                'DESECHADO'  => 'secondary',
            ];
            $ec = $estadoColor[$n['estado']] ?? 'secondary';
            ?>
            <tr class="<?= $n['estado']==='DESECHADO' ? 'table-secondary' : '' ?>">
                <td class="font-monospace fw-semibold"><?= h($n['numero_serie']) ?></td>
                <td>
                    <div class="fw-semibold"><?= h($n['marca'] ?? '—') ?></div>
                    <div class="text-muted"><?= h($n['modelo'] ?? '') ?></div>
                </td>
                <td><?= h($n['tamaño'] ?? '—') ?></td>
                <td><span class="badge bg-<?= $ec ?>"><?= $n['estado'] ?></span></td>
                <td>
                    <?php if($n['equipo_nombre']): ?>
                    <div class="fw-semibold"><?= h($n['codigo_interno']) ?></div>
                    <div class="text-muted"><?= h($n['posicion'] ?? '') ?></div>
                    <?php else: ?>
                    <span class="text-muted">—</span>
                    <?php endif; ?>
                </td>
                <td><?= $n['horas_totales'] > 0 ? numero($n['horas_totales'],0).'h' : '—' ?></td>
                <td><?= $n['km_totales'] > 0 ? numero($n['km_totales'],0).' km' : '—' ?></td>
                <td class="text-center"><?= $n['reencauches'] ?></td>
                <td><?= $n['fecha_compra'] ? fechaCorta($n['fecha_compra']) : '—' ?></td>
                <td>
                    <a href="form.php?id=<?= $n['id'] ?>" class="btn btn-sm btn-outline-primary" title="Editar">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <?php if($n['estado'] === 'MONTADO' && $n['asig_id']): ?>
                    <button class="btn btn-sm btn-outline-warning" title="Desmontar"
                            onclick="desmontar(<?= $n['asig_id'] ?>)">
                        <i class="bi bi-arrow-down-circle"></i>
                    </button>
                    <?php elseif($n['estado'] === 'DISPONIBLE'): ?>
                    <a href="montar.php?neumatico_id=<?= $n['id'] ?>" class="btn btn-sm btn-outline-success" title="Montar">
                        <i class="bi bi-arrow-up-circle"></i>
                    </a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($neumsData)): ?>
            <tr><td colspan="10" class="text-center py-5 text-muted">Sin neumáticos registrados</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal desmontar -->
<div class="modal fade" id="modalDesmontar" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Desmontar Neumático</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <?= csrfField() ?>
                <input type="hidden" name="accion" value="desmontar">
                <input type="hidden" name="asignacion_id" id="inputAsigId">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Fecha de remoción</label>
                        <input type="date" name="fecha_remocion" class="form-control form-control-sm"
                               value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Horómetro al retirar</label>
                        <div class="input-group input-group-sm">
                            <input type="number" name="horometro_remocion" class="form-control" step="0.1" min="0" placeholder="0.0">
                            <span class="input-group-text">h</span>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-warning btn-sm">Desmontar</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php
$extraJs = <<<JS
<script>
function desmontar(asigId) {
    document.getElementById('inputAsigId').value = asigId;
    new bootstrap.Modal(document.getElementById('modalDesmontar')).show();
}
</script>
JS;
include __DIR__ . '/../includes/footer.php';
?>
