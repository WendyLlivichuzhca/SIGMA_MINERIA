<?php
$paginaActual = basename($_SERVER['PHP_SELF']);
$carpetaActual = basename(dirname($_SERVER['PHP_SELF']));

function linkActivo(string $archivo, string $carpeta = ''): string {
    global $paginaActual, $carpetaActual;
    if ($carpeta && $carpetaActual === $carpeta) {
        return 'active';
    }
    if (!$carpeta && $paginaActual === $archivo) {
        return 'active';
    }
    return '';
}

try {
    ejecutarAlertasAutomaticasSiCorresponde();
    $fallasAbiertas = (int)(db()->query("SELECT COUNT(*) FROM reportes_fallas WHERE estado='ABIERTA'")->fetchColumn() ?? 0);
    $otAbiertas = (int)(db()->query("SELECT COUNT(*) FROM ordenes_trabajo WHERE estado IN ('PENDIENTE','EN_PROCESO')")->fetchColumn() ?? 0);
    $stockCritico = (int)(db()->query("
        SELECT COUNT(*)
        FROM repuestos r
        LEFT JOIN inventario i ON i.repuesto_id = r.id AND i.bodega_id = 1
        WHERE r.stock_minimo > 0
          AND (r.stock_actual - COALESCE(i.reservado, 0)) <= r.stock_minimo
    ")->fetchColumn() ?? 0);
    $planesVencidos = (int)(db()->query("SELECT COUNT(*) FROM planes_mantenimiento WHERE activo=1 AND proximo_vencimiento < NOW()")->fetchColumn() ?? 0);
    $notifSinLeer = (int)(db()->query("SELECT COUNT(*) FROM notificaciones WHERE usuario_id=" . (int)$_SESSION['usuario_id'] . " AND leido=0")->fetchColumn() ?? 0);
} catch (Throwable $e) {
    $fallasAbiertas = 0;
    $otAbiertas = 0;
    $stockCritico = 0;
    $planesVencidos = 0;
    $notifSinLeer = 0;
}

$raiz = ($carpetaActual === '.' || $paginaActual === 'dashboard.php' || $paginaActual === 'login.php') ? './' : '../';

$usuario = usuarioActual();
$iniciales = strtoupper(mb_substr($usuario['nombre'] ?? 'U', 0, 2));
$nombreUser = $usuario['nombre'] ?? 'Usuario';
$rolUser = $usuario['rol'] ?? '';
?>

<nav class="sidebar">
    <div class="sidebar-logo">
        <div class="logo-icon">S</div>
        <div>
            <div class="logo-text">SIM</div>
            <div class="logo-sub">Sistema de Mantenimiento</div>
        </div>
    </div>

    <?php if (puede('dashboard.ver')): ?>
    <div class="nav-section">
        <a href="<?= $raiz ?>dashboard.php" class="nav-item <?= linkActivo('dashboard.php') ?>">
            <span class="nav-icon"><i class="bi bi-speedometer2"></i></span> Dashboard
        </a>
    </div>
    <?php endif; ?>

    <?php if (puede('equipos.ver') || puede('partes.ver') || puede('fallas.ver') || puede('combustible.ver') || puede('neumaticos.ver')): ?>
    <div class="nav-section">
        <div class="nav-label">Operacion</div>

        <?php if (puede('equipos.ver')): ?>
        <a href="<?= $raiz ?>equipos/index.php" class="nav-item <?= linkActivo('index.php', 'equipos') ?>">
            <span class="nav-icon"><i class="bi bi-truck"></i></span> Equipos
        </a>
        <?php endif; ?>

        <?php if (puede('partes.ver')): ?>
        <a href="<?= $raiz ?>partes/index.php" class="nav-item <?= linkActivo('index.php', 'partes') ?>">
            <span class="nav-icon"><i class="bi bi-file-earmark-text"></i></span> Partes Diarios
        </a>
        <?php endif; ?>

        <?php if (puede('fallas.ver')): ?>
        <a href="<?= $raiz ?>fallas/index.php" class="nav-item <?= linkActivo('index.php', 'fallas') ?>">
            <span class="nav-icon"><i class="bi bi-exclamation-triangle"></i></span> Fallas
            <?php if ($fallasAbiertas > 0): ?>
            <span class="nav-badge"><?= $fallasAbiertas ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>

        <?php if (puede('combustible.ver')): ?>
        <a href="<?= $raiz ?>combustible/index.php" class="nav-item <?= linkActivo('index.php', 'combustible') ?>">
            <span class="nav-icon"><i class="bi bi-fuel-pump"></i></span> Combustible
        </a>
        <?php endif; ?>

        <?php if (puede('neumaticos.ver')): ?>
        <a href="<?= $raiz ?>neumaticos/index.php" class="nav-item <?= linkActivo('index.php', 'neumaticos') ?>">
            <span class="nav-icon"><i class="bi bi-circle"></i></span> Neumaticos
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (puede('ordenes.ver') || puede('planes.ver')): ?>
    <div class="nav-section">
        <div class="nav-label">Mantenimiento</div>

        <?php if (puede('ordenes.ver')): ?>
        <a href="<?= $raiz ?>ordenes/kanban.php" class="nav-item <?= linkActivo('kanban.php', 'ordenes') ?>">
            <span class="nav-icon"><i class="bi bi-kanban"></i></span> Ordenes de Trabajo
            <?php if ($otAbiertas > 0): ?>
            <span class="nav-badge"><?= $otAbiertas ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>

        <?php if (puede('planes.ver')): ?>
        <a href="<?= $raiz ?>planes/index.php" class="nav-item <?= linkActivo('index.php', 'planes') ?>">
            <span class="nav-icon"><i class="bi bi-calendar-check"></i></span> Planes Preventivos
            <?php if ($planesVencidos > 0): ?>
            <span class="nav-badge"><?= $planesVencidos ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (puede('inventario.ver') || puede('compras.ver') || puede('proveedores.ver')): ?>
    <div class="nav-section">
        <div class="nav-label">Logistica</div>

        <?php if (puede('inventario.ver')): ?>
        <a href="<?= $raiz ?>inventario/index.php" class="nav-item <?= linkActivo('index.php', 'inventario') ?>">
            <span class="nav-icon"><i class="bi bi-boxes"></i></span> Inventario
            <?php if ($stockCritico > 0): ?>
            <span class="nav-badge"><?= $stockCritico ?></span>
            <?php endif; ?>
        </a>
        <?php endif; ?>

        <?php if (puede('compras.ver')): ?>
        <a href="<?= $raiz ?>compras/index.php" class="nav-item <?= linkActivo('index.php', 'compras') ?>">
            <span class="nav-icon"><i class="bi bi-cart3"></i></span> Compras
        </a>
        <?php endif; ?>

        <?php if (puede('proveedores.ver')): ?>
        <a href="<?= $raiz ?>proveedores/index.php" class="nav-item <?= linkActivo('index.php', 'proveedores') ?>">
            <span class="nav-icon"><i class="bi bi-building"></i></span> Proveedores
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (puede('reportes.ver') || puede('documentos.ver')): ?>
    <div class="nav-section">
        <div class="nav-label">Informes</div>

        <?php if (puede('reportes.ver')): ?>
        <a href="<?= $raiz ?>reportes/index.php" class="nav-item <?= linkActivo('index.php', 'reportes') ?>">
            <span class="nav-icon"><i class="bi bi-graph-up"></i></span> Reportes y KPIs
        </a>
        <?php endif; ?>

        <?php if (puede('documentos.ver')): ?>
        <a href="<?= $raiz ?>documentos/index.php" class="nav-item <?= linkActivo('index.php', 'documentos') ?>">
            <span class="nav-icon"><i class="bi bi-folder2-open"></i></span> Base de Conocimientos
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (puede('usuarios.gestionar') || puede('configuracion.ver')): ?>
    <div class="nav-section">
        <div class="nav-label">Sistema</div>

        <?php if (puede('usuarios.gestionar')): ?>
        <a href="<?= $raiz ?>usuarios/index.php" class="nav-item <?= linkActivo('index.php', 'usuarios') ?>">
            <span class="nav-icon"><i class="bi bi-people"></i></span> Usuarios
        </a>
        <?php endif; ?>

        <?php if (puede('configuracion.ver')): ?>
        <a href="<?= $raiz ?>configuracion/index.php" class="nav-item <?= linkActivo('index.php', 'configuracion') ?>">
            <span class="nav-icon"><i class="bi bi-gear"></i></span> Configuracion
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="sidebar-user">
        <div class="user-avatar"><?= h($iniciales) ?></div>
        <div style="flex:1;min-width:0;">
            <div class="user-name"><?= h(mb_substr($nombreUser, 0, 18)) ?></div>
            <div class="user-role"><?= h($rolUser) ?></div>
        </div>
        <a href="<?= $raiz ?>logout.php" class="sidebar-logout" title="Cerrar sesion">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</nav>
