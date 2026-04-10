<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('documentos.ver', '../dashboard.php');

$pageTitle = 'Base de Conocimientos';
$errors = [];

$catIconos = [
    'Manual' => 'book',
    'Procedimiento' => 'clipboard-check',
    'Plano' => 'bounding-box',
    'Ficha Tecnica' => 'tools',
    'Certificado' => 'patch-check',
    'Seguridad' => 'shield-check',
    'Garantia' => 'file-earmark-lock',
    'Informe' => 'bar-chart',
    'Otro' => 'folder2-open',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'nuevo') {
        if (!puede('documentos.subir')) {
            flash('danger', 'No tienes permiso para subir documentos.');
            header('Location: index.php');
            exit;
        }

        $titulo = trim($_POST['titulo'] ?? '');
        $categoria = trim($_POST['categoria'] ?? '') ?: null;
        $descripcion = trim($_POST['descripcion'] ?? '') ?: null;
        $etiquetas = trim($_POST['etiquetas'] ?? '') ?: null;
        $equipoId = (int)($_POST['equipo_id'] ?? 0) ?: null;

        if ($titulo === '') {
            $errors[] = 'El titulo es obligatorio.';
        }
        if (empty($_FILES['archivo']) || (int)($_FILES['archivo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errors[] = 'Debes seleccionar un archivo.';
        }

        if (!$errors) {
            try {
                $rutas = guardarArchivosSubidos(
                    'archivo',
                    'documentos',
                    ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'zip', 'dwg']
                );

                if (!$rutas) {
                    throw new RuntimeException('No se pudo guardar el archivo.');
                }

                $rutaArchivo = $rutas[0];
                $nombreArchivo = $_FILES['archivo']['name'];
                $tamanoArchivo = (int)($_FILES['archivo']['size'] ?? 0);
                $tipoMime = $_FILES['archivo']['type'] ?? null;

                db()->prepare("
                    INSERT INTO documentos
                        (titulo, categoria, equipo_id, ruta_archivo, nombre_archivo, tamano_archivo,
                         tipo_mime, descripcion, etiquetas, subido_por_id, creado_en, actualizado_en)
                    VALUES (?,?,?,?,?,?,?,?,?,?,NOW(),NOW())
                ")->execute([
                    $titulo,
                    $categoria,
                    $equipoId,
                    $rutaArchivo,
                    $nombreArchivo,
                    $tamanoArchivo,
                    $tipoMime,
                    $descripcion,
                    $etiquetas,
                    $_SESSION['usuario_id'],
                ]);

                flash('success', 'Documento subido correctamente.');
                header('Location: index.php');
                exit;
            } catch (Throwable $e) {
                $errors[] = $e->getMessage();
            }
        }
    }

    if ($accion === 'eliminar') {
        if (!puede('documentos.eliminar')) {
            flash('danger', 'No tienes permiso para eliminar documentos.');
            header('Location: index.php');
            exit;
        }

        $docId = (int)($_POST['doc_id'] ?? 0);
        $stmtDoc = db()->prepare("SELECT * FROM documentos WHERE id=? LIMIT 1");
        $stmtDoc->execute([$docId]);
        $doc = $stmtDoc->fetch();

        if ($doc) {
            db()->prepare("DELETE FROM documentos WHERE id=?")->execute([$docId]);

            $rutaLocal = realpath(__DIR__ . '/../' . ltrim((string)$doc['ruta_archivo'], '/\\'));
            $baseUploads = realpath(__DIR__ . '/../uploads');
            if ($rutaLocal && $baseUploads && strncmp($rutaLocal, $baseUploads, strlen($baseUploads)) === 0 && is_file($rutaLocal)) {
                @unlink($rutaLocal);
            }

            flash('success', 'Documento eliminado.');
        }

        header('Location: index.php');
        exit;
    }
}

$buscar = trim($_GET['buscar'] ?? '');
$categoria = trim($_GET['categoria'] ?? '');
$equipoId = (int)($_GET['equipo_id'] ?? 0);

$where = ['1=1'];
$params = [];

if ($buscar !== '') {
    $where[] = '(d.titulo LIKE ? OR d.etiquetas LIKE ? OR d.descripcion LIKE ? OR d.nombre_archivo LIKE ?)';
    $like = '%' . $buscar . '%';
    $params = array_merge($params, [$like, $like, $like, $like]);
}
if ($categoria !== '') {
    $where[] = 'd.categoria = ?';
    $params[] = $categoria;
}
if ($equipoId > 0) {
    $where[] = 'd.equipo_id = ?';
    $params[] = $equipoId;
}

$sqlWhere = implode(' AND ', $where);

$stmtDocs = db()->prepare("
    SELECT
        d.*,
        u.nombre AS subido_por,
        e.nombre AS equipo_nombre,
        e.codigo_interno
    FROM documentos d
    LEFT JOIN usuarios u ON u.id = d.subido_por_id
    LEFT JOIN equipos e ON e.id = d.equipo_id
    WHERE $sqlWhere
    ORDER BY d.creado_en DESC
    LIMIT 100
");
$stmtDocs->execute($params);
$docsData = $stmtDocs->fetchAll();

$cats = db()->query("SELECT DISTINCT categoria FROM documentos WHERE categoria IS NOT NULL AND categoria != '' ORDER BY categoria")->fetchAll(PDO::FETCH_COLUMN);
$equipos = db()->query("SELECT id, nombre, codigo_interno FROM equipos WHERE estado != 'BAJA' ORDER BY nombre")->fetchAll();
$totalDocs = (int)(db()->query("SELECT COUNT(*) FROM documentos")->fetchColumn() ?? 0);
$totalCats = (int)(db()->query("SELECT COUNT(DISTINCT categoria) FROM documentos WHERE categoria IS NOT NULL AND categoria != ''")->fetchColumn() ?? 0);
$conEtiq = (int)(db()->query("SELECT COUNT(*) FROM documentos WHERE etiquetas IS NOT NULL AND etiquetas != ''")->fetchColumn() ?? 0);

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <i class="bi bi-folder2-open text-primary fs-4 mb-1 d-block"></i>
            <div class="fw-bold fs-4 text-primary"><?= $totalDocs ?></div>
            <div class="text-muted small">Total documentos</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <i class="bi bi-tags text-success fs-4 mb-1 d-block"></i>
            <div class="fw-bold fs-4 text-success"><?= $totalCats ?></div>
            <div class="text-muted small">Categorias</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <i class="bi bi-search text-warning fs-4 mb-1 d-block"></i>
            <div class="fw-bold fs-4 text-warning"><?= count($docsData) ?></div>
            <div class="text-muted small">Resultados</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="kpi-card text-center">
            <i class="bi bi-hash text-secondary fs-4 mb-1 d-block"></i>
            <div class="fw-bold fs-4 text-secondary"><?= $conEtiq ?></div>
            <div class="text-muted small">Con etiquetas</div>
        </div>
    </div>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <ul class="mb-0">
        <?php foreach ($errors as $error): ?>
        <li><?= h($error) ?></li>
        <?php endforeach; ?>
    </ul>
</div>
<?php endif; ?>

<div class="d-flex flex-wrap gap-2 justify-content-between align-items-end mb-3">
    <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
        <input type="text" name="buscar" class="search-input" placeholder="Buscar documento..." value="<?= h($buscar) ?>" style="width: 240px;">
        <select name="categoria" class="form-select form-select-sm" style="min-width: 180px;">
            <option value="">Todas las categorias</option>
            <?php foreach ($cats as $cat): ?>
            <option value="<?= h($cat) ?>" <?= $categoria === $cat ? 'selected' : '' ?>><?= h($cat) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="equipo_id" class="form-select form-select-sm" style="min-width: 200px;">
            <option value="">Todos los equipos</option>
            <?php foreach ($equipos as $eq): ?>
            <option value="<?= $eq['id'] ?>" <?= $equipoId === (int)$eq['id'] ? 'selected' : '' ?>>
                <?= h($eq['codigo_interno']) ?> - <?= h(limitar($eq['nombre'], 24)) ?>
            </option>
            <?php endforeach; ?>
        </select>
        <button class="btn btn-primary btn-sm">
            <i class="bi bi-search"></i> Buscar
        </button>
        <a href="index.php" class="btn btn-outline-secondary btn-sm">Limpiar</a>
    </form>

    <?php if (puede('documentos.subir')): ?>
    <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalNuevo">
        <i class="bi bi-plus-circle me-1"></i>Subir documento
    </button>
    <?php endif; ?>
</div>

<?php if (empty($buscar) && empty($categoria) && !$equipoId && $cats): ?>
<div class="d-flex flex-wrap gap-2 mb-4">
    <?php foreach ($cats as $cat): ?>
    <?php
    $stmtCount = db()->prepare("SELECT COUNT(*) FROM documentos WHERE categoria = ?");
    $stmtCount->execute([$cat]);
    $countCat = (int)$stmtCount->fetchColumn();
    $icon = $catIconos[$cat] ?? $catIconos['Otro'];
    ?>
    <a href="?categoria=<?= urlencode($cat) ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-<?= $icon ?> me-1"></i><?= h($cat) ?> <span class="badge text-bg-light ms-1"><?= $countCat ?></span>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (!$docsData): ?>
<div class="card p-5 text-center text-muted">
    <div class="fs-1 mb-2"><i class="bi bi-folder2-open"></i></div>
    <div class="fw-bold" style="font-size: 16px; color: var(--primary)">No hay documentos</div>
    <div class="mt-1">Sube el primer archivo para comenzar la base de conocimientos.</div>
    <?php if (puede('documentos.subir')): ?>
    <button class="btn btn-primary btn-sm mt-3 mx-auto" style="width: fit-content;" data-bs-toggle="modal" data-bs-target="#modalNuevo">
        <i class="bi bi-plus-circle me-1"></i>Subir primer documento
    </button>
    <?php endif; ?>
</div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($docsData as $doc):
        $ext = strtolower(pathinfo((string)$doc['nombre_archivo'], PATHINFO_EXTENSION));
        $extIconos = ['pdf' => 'file-earmark-pdf', 'doc' => 'file-earmark-word', 'docx' => 'file-earmark-word', 'xls' => 'file-earmark-excel', 'xlsx' => 'file-earmark-excel', 'png' => 'file-earmark-image', 'jpg' => 'file-earmark-image', 'jpeg' => 'file-earmark-image', 'webp' => 'file-earmark-image', 'gif' => 'file-earmark-image', 'zip' => 'file-earmark-zip', 'dwg' => 'file-earmark-richtext'];
        $icon = $extIconos[$ext] ?? 'file-earmark';
        $catIcon = $catIconos[$doc['categoria'] ?? 'Otro'] ?? $catIconos['Otro'];
        $tamanoMb = !empty($doc['tamano_archivo']) ? round(((float)$doc['tamano_archivo']) / 1024 / 1024, 2) : null;
    ?>
    <div class="col-md-6 col-lg-4">
        <div class="card h-100">
            <div class="card-body p-3">
                <div class="d-flex align-items-start gap-3 mb-2">
                    <div class="fs-2 text-primary"><i class="bi bi-<?= $icon ?>"></i></div>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-bold" style="font-size: 14px; color: var(--primary); line-height: 1.3;">
                            <?= h($doc['titulo']) ?>
                        </div>
                        <?php if (!empty($doc['categoria'])): ?>
                        <span class="badge text-bg-light mt-1">
                            <i class="bi bi-<?= $catIcon ?> me-1"></i><?= h($doc['categoria']) ?>
                        </span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="small text-muted mb-2">
                    <?= h($doc['nombre_archivo']) ?>
                    <?php if ($tamanoMb !== null): ?>
                    · <?= numero($tamanoMb, 2) ?> MB
                    <?php endif; ?>
                </div>

                <?php if (!empty($doc['descripcion'])): ?>
                <p class="text-muted mb-2" style="font-size: 12px; line-height: 1.4;">
                    <?= h(limitar($doc['descripcion'], 100)) ?>
                </p>
                <?php endif; ?>

                <?php if (!empty($doc['equipo_nombre'])): ?>
                <div class="d-flex align-items-center gap-1 mb-2 small text-muted">
                    <i class="bi bi-truck"></i>
                    <span><?= h($doc['codigo_interno']) ?> - <?= h(limitar($doc['equipo_nombre'], 28)) ?></span>
                </div>
                <?php endif; ?>

                <?php if (!empty($doc['etiquetas'])): ?>
                <div class="d-flex flex-wrap gap-1 mb-2">
                    <?php foreach (explode(',', $doc['etiquetas']) as $tag): ?>
                    <span class="badge text-bg-secondary"><?= h(trim($tag)) ?></span>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center mt-2 pt-2" style="border-top: 1px solid #f1f5f9;">
                    <span class="small text-muted">
                        <i class="bi bi-person me-1"></i><?= h($doc['subido_por'] ?? 'Sistema') ?>
                        · <?= fechaCorta($doc['creado_en']) ?>
                    </span>
                    <div class="d-flex gap-1">
                        <a href="<?= h(assetUrl($doc['ruta_archivo'])) ?>" target="_blank" class="btn btn-primary btn-sm">
                            <i class="bi bi-box-arrow-up-right"></i>
                        </a>
                        <?php if (puede('documentos.eliminar')): ?>
                        <form method="POST" class="d-inline" onsubmit="return confirm('Eliminar este documento?')">
                            <?= csrfField() ?>
                            <input type="hidden" name="accion" value="eliminar">
                            <input type="hidden" name="doc_id" value="<?= $doc['id'] ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (puede('documentos.subir')): ?>
<div class="modal fade" id="modalNuevo" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-folder-plus me-2 text-success"></i>Subir documento
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <?= csrfField() ?>
                <input type="hidden" name="accion" value="nuevo">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Titulo <span class="text-danger">*</span></label>
                            <input type="text" name="titulo" class="form-control" required placeholder="Ej: Manual de operacion excavadora CAT 390F">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Categoria</label>
                            <select name="categoria" class="form-select">
                                <option value="">-- Sin categoria --</option>
                                <?php foreach (array_keys($catIconos) as $cat): ?>
                                <option value="<?= h($cat) ?>"><?= h($cat) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Equipo relacionado</label>
                            <select name="equipo_id" class="form-select">
                                <option value="">-- General / Sin equipo --</option>
                                <?php foreach ($equipos as $eq): ?>
                                <option value="<?= $eq['id'] ?>"><?= h($eq['codigo_interno']) ?> - <?= h($eq['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Descripcion</label>
                            <textarea name="descripcion" class="form-control" rows="3" placeholder="Descripcion breve del contenido del documento..."></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Etiquetas</label>
                            <input type="text" name="etiquetas" class="form-control" placeholder="Ej: hidraulico, mantenimiento, caterpillar">
                            <div class="form-text">Separa las etiquetas con comas para facilitar la busqueda.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Archivo <span class="text-danger">*</span></label>
                            <input type="file" name="archivo" class="form-control" required accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.webp,.gif,.zip,.dwg">
                            <div class="form-text">Formatos permitidos: PDF, Word, Excel, imagenes, ZIP y DWG. Maximo 8 MB.</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle me-1"></i>Guardar documento
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
