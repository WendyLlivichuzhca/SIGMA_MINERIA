<div class="main-content">
    <div class="topbar">
        <div class="topbar-title"><?= h($pageTitle ?? '') ?></div>
        <div class="topbar-right">
            <a href="<?= $raiz ?>notificaciones/index.php" class="notif-btn" title="Notificaciones">
                <i class="bi bi-bell"></i>
                <?php if (($notifSinLeer ?? 0) > 0): ?>
                <span class="notif-dot"></span>
                <?php endif; ?>
            </a>

            <span style="font-size:12px;color:var(--text-muted);">
                <i class="bi bi-calendar3 me-1"></i><?= date('d/m/Y') ?>
            </span>

            <?php
            $acciones = [
                'fallas' => ['href' => $raiz . 'fallas/nueva.php', 'label' => '+ Reportar Falla', 'class' => 'btn btn-danger btn-sm', 'permiso' => 'fallas.crear'],
                'ordenes' => ['href' => $raiz . 'ordenes/nueva.php', 'label' => '+ Nueva OT', 'class' => 'btn btn-primary btn-sm', 'permiso' => 'ordenes.crear'],
                'inventario' => ['href' => $raiz . 'inventario/movimiento.php', 'label' => '+ Movimiento', 'class' => 'btn btn-success btn-sm', 'permiso' => 'inventario.movimientos'],
                'equipos' => ['href' => $raiz . 'equipos/form.php', 'label' => '+ Nuevo Equipo', 'class' => 'btn btn-primary btn-sm', 'permiso' => 'equipos.editar'],
                'planes' => ['href' => $raiz . 'planes/form.php', 'label' => '+ Nuevo Plan', 'class' => 'btn btn-primary btn-sm', 'permiso' => 'planes.editar'],
                'partes' => ['href' => $raiz . 'partes/form.php', 'label' => '+ Nuevo Parte', 'class' => 'btn btn-primary btn-sm', 'permiso' => 'partes.crear'],
                'neumaticos' => ['href' => $raiz . 'neumaticos/form.php', 'label' => '+ Nuevo Neumatico', 'class' => 'btn btn-primary btn-sm', 'permiso' => 'neumaticos.editar'],
                'proveedores' => ['href' => $raiz . 'proveedores/index.php', 'label' => '+ Nuevo Proveedor', 'class' => 'btn btn-primary btn-sm', 'permiso' => 'proveedores.gestionar'],
                'combustible' => ['href' => $raiz . 'combustible/nuevo.php', 'label' => '+ Registrar', 'class' => 'btn btn-warning btn-sm', 'permiso' => 'combustible.crear'],
                'documentos' => ['href' => $raiz . 'documentos/index.php', 'label' => '+ Documento', 'class' => 'btn btn-success btn-sm', 'permiso' => 'documentos.subir'],
                'dashboard' => ['href' => $raiz . 'fallas/nueva.php', 'label' => '+ Nueva Falla', 'class' => 'btn btn-accent btn-sm', 'permiso' => 'fallas.crear'],
            ];

            $key = $carpetaActual === '.' ? 'dashboard' : $carpetaActual;
            if (isset($acciones[$key]) && puede($acciones[$key]['permiso'])):
                $ac = $acciones[$key];
            ?>
            <a href="<?= $ac['href'] ?>" class="<?= $ac['class'] ?>"><?= $ac['label'] ?></a>
            <?php endif; ?>
        </div>
    </div>
    <div class="page-content">
        <?= mostrarFlash() ?>
