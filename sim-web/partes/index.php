<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('partes.ver', '../dashboard.php');

$pageTitle = 'Partes Diarios';

// ─── Filtros ──────────────────────────────────────────────────────────────────
$equipoId = (int)($_GET['equipo_id'] ?? 0);
$turno    = $_GET['turno'] ?? '';
$fecha    = $_GET['fecha'] ?? '';

$where  = ['1=1'];
$params = [];

if ($equipoId) { $where[] = 'rd.equipo_id = ?';  $params[] = $equipoId; }
if ($turno)    { $where[] = 'rd.turno = ?';       $params[] = $turno; }
if ($fecha)    { $where[] = 'rd.fecha = ?';        $params[] = $fecha; }

$partes = db()->prepare("
    SELECT rd.*,
           e.nombre  AS equipo_nombre, e.codigo_interno,
           u.nombre  AS operador_nombre,
           s.nombre  AS supervisor_nombre
    FROM reportes_diarios rd
    LEFT JOIN equipos     e ON e.id = rd.equipo_id
    LEFT JOIN usuarios    u ON u.id = rd.operador_id
    LEFT JOIN usuarios    s ON s.id = rd.supervisor_turno_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY rd.fecha DESC, rd.turno DESC
    LIMIT 100
");
$partes->execute($params);
$partesData = $partes->fetchAll();

// Para filtro: lista de equipos
$equipos = db()->query("SELECT id, nombre, codigo_interno FROM equipos WHERE estado!='BAJA' ORDER BY nombre")->fetchAll();

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<!-- Filtros + acción -->
<div class="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
        <div>
            <label class="form-label small mb-1">Equipo</label>
            <select name="equipo_id" class="form-select form-select-sm" style="min-width:180px">
                <option value="">Todos los equipos</option>
                <?php foreach($equipos as $eq): ?>
                <option value="<?= $eq['id'] ?>" <?= $equipoId==$eq['id']?'selected':'' ?>>
                    <?= h($eq['codigo_interno']) ?> — <?= h(limitar($eq['nombre'],25)) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="form-label small mb-1">Turno</label>
            <select name="turno" class="form-select form-select-sm">
                <option value="">Todos</option>
                <option value="DIA"   <?= $turno==='DIA'  ?'selected':'' ?>>DÍA</option>
                <option value="NOCHE" <?= $turno==='NOCHE'?'selected':'' ?>>NOCHE</option>
            </select>
        </div>
        <div>
            <label class="form-label small mb-1">Fecha</label>
            <input type="date" name="fecha" class="form-control form-control-sm" value="<?= h($fecha) ?>">
        </div>
        <button class="btn btn-sm btn-primary align-self-end"><i class="bi bi-search"></i> Filtrar</button>
        <a href="index.php" class="btn btn-sm btn-outline-secondary align-self-end">Limpiar</a>
    </form>
    <a href="form.php" class="btn btn-sm btn-success">
        <i class="bi bi-plus-circle me-1"></i>Nuevo Parte
    </a>
</div>

<!-- Estadísticas rápidas -->
<?php
$statsHoy = db()->query("
    SELECT COUNT(*) AS total,
           SUM(CASE WHEN turno='DIA'   THEN 1 ELSE 0 END) AS dia,
           SUM(CASE WHEN turno='NOCHE' THEN 1 ELSE 0 END) AS noche
    FROM reportes_diarios WHERE fecha=CURDATE()
")->fetch();
?>
<div class="row g-2 mb-3">
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <i class="bi bi-file-earmark-text text-primary fs-4 mb-1 d-block"></i>
            <div class="fw-bold fs-5"><?= count($partesData) ?></div>
            <div class="text-muted" style="font-size:.72rem">Registros mostrados</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <i class="bi bi-sun text-warning fs-4 mb-1 d-block"></i>
            <div class="fw-bold fs-5"><?= $statsHoy['dia'] ?? 0 ?></div>
            <div class="text-muted" style="font-size:.72rem">Turno día (hoy)</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <i class="bi bi-moon-stars text-info fs-4 mb-1 d-block"></i>
            <div class="fw-bold fs-5"><?= $statsHoy['noche'] ?? 0 ?></div>
            <div class="text-muted" style="font-size:.72rem">Turno noche (hoy)</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <i class="bi bi-calendar-check text-success fs-4 mb-1 d-block"></i>
            <div class="fw-bold fs-5"><?= $statsHoy['total'] ?? 0 ?></div>
            <div class="text-muted" style="font-size:.72rem">Total partes hoy</div>
        </div>
    </div>
</div>

<!-- Tabla -->
<div class="card-sim">
    <div class="table-responsive">
        <table class="table mb-0 small">
            <thead class="table-light">
                <tr>
                    <th>Fecha</th>
                    <th>Turno</th>
                    <th>Equipo</th>
                    <th>Operador</th>
                    <th>Supervisor</th>
                    <th>Horómetro</th>
                    <th>Km</th>
                    <th>Novedades</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($partesData as $p): ?>
            <tr>
                <td class="fw-semibold"><?= fechaCorta($p['fecha']) ?></td>
                <td>
                    <span class="badge bg-<?= $p['turno']==='DIA' ? 'warning text-dark' : 'dark' ?>">
                        <?= $p['turno']==='DIA' ? '☀️ DÍA' : '🌙 NOCHE' ?>
                    </span>
                </td>
                <td>
                    <div class="fw-semibold"><?= h($p['codigo_interno'] ?? '—') ?></div>
                    <div class="text-muted"><?= h(limitar($p['equipo_nombre'] ?? '—', 20)) ?></div>
                </td>
                <td><?= h($p['operador_nombre'] ?? '—') ?></td>
                <td><?= h($p['supervisor_nombre'] ?? '—') ?></td>
                <td>
                    <?php if($p['horometro_inicio'] !== null): ?>
                    <?= numero($p['horometro_inicio'],1) ?> → <?= numero($p['horometro_fin'] ?? $p['horometro_inicio'],1) ?>h
                    <?php else: ?>—<?php endif; ?>
                </td>
                <td>
                    <?php if($p['km_inicio'] !== null): ?>
                    <?= numero($p['km_inicio'],0) ?> → <?= numero($p['km_fin'] ?? $p['km_inicio'],0) ?>
                    <?php else: ?>—<?php endif; ?>
                </td>
                <td>
                    <?php
                    $fotosParte = !empty($p['fotos']) ? json_decode($p['fotos'], true) : [];
                    $tieneFotos = is_array($fotosParte) && !empty($fotosParte);
                    ?>
                    <?php if($p['incidentes']): ?>
                    <div><span class="badge bg-danger me-1">!</span><?= h(limitar($p['incidentes'], 30)) ?></div>
                    <?php else: ?>
                    <div class="text-muted">Sin incidentes</div>
                    <?php endif; ?>
                    <?php if($tieneFotos): ?>
                    <div class="text-info" style="font-size:.75rem"><i class="bi bi-paperclip me-1"></i><?= count($fotosParte) ?> archivo(s)</div>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="form.php?id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary" title="Editar">
                        <i class="bi bi-pencil"></i>
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($partesData)): ?>
            <tr><td colspan="9" class="text-center py-5 text-muted">Sin partes diarios registrados</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
