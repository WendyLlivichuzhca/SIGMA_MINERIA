<?php
/**
 * SIM Mineria - Funciones auxiliares globales
 */

// Autenticacion
function usuarioLogueado(): bool {
    return isset($_SESSION['usuario_id']);
}

function requireLogin(): void {
    if (!usuarioLogueado()) {
        header('Location: /sim-web/login.php');
        exit;
    }
}

function usuarioActual(): array {
    return $_SESSION['usuario'] ?? [];
}

function tieneRol(string ...$roles): bool {
    $rolActual = $_SESSION['usuario']['rol'] ?? '';
    return in_array($rolActual, $roles, true);
}

function esAdmin(): bool {
    return tieneRol('Admin');
}

function esSupervisor(): bool {
    return tieneRol('Admin', 'Supervisor');
}

function esMecanico(): bool {
    return tieneRol('Admin', 'Supervisor', 'Mecanico');
}

function matrizPermisosRoles(): array {
    return [
        'Admin' => [
            'dashboard.ver',
            'equipos.ver', 'equipos.editar',
            'partes.ver', 'partes.crear',
            'fallas.ver', 'fallas.crear', 'fallas.gestionar',
            'combustible.ver', 'combustible.crear',
            'neumaticos.ver', 'neumaticos.editar',
            'ordenes.ver', 'ordenes.crear', 'ordenes.gestionar',
            'planes.ver', 'planes.editar',
            'inventario.ver', 'inventario.movimientos',
            'compras.ver', 'compras.gestionar', 'compras.solicitar', 'compras.aprobar', 'compras.emitir_oc', 'compras.recibir',
            'proveedores.ver', 'proveedores.gestionar',
            'reportes.ver',
            'documentos.ver', 'documentos.subir', 'documentos.eliminar',
            'usuarios.gestionar',
            'configuracion.ver',
        ],
        'Supervisor' => [
            'dashboard.ver',
            'equipos.ver', 'equipos.editar',
            'partes.ver', 'partes.crear',
            'fallas.ver', 'fallas.crear', 'fallas.gestionar',
            'combustible.ver', 'combustible.crear',
            'neumaticos.ver', 'neumaticos.editar',
            'ordenes.ver', 'ordenes.crear', 'ordenes.gestionar',
            'planes.ver', 'planes.editar',
            'inventario.ver', 'inventario.movimientos',
            'compras.ver', 'compras.gestionar', 'compras.solicitar', 'compras.aprobar', 'compras.emitir_oc', 'compras.recibir',
            'proveedores.ver',
            'reportes.ver',
            'documentos.ver', 'documentos.subir', 'documentos.eliminar',
        ],
        'Mecanico' => [
            'dashboard.ver',
            'equipos.ver',
            'partes.ver', 'partes.crear',
            'fallas.ver', 'fallas.crear', 'fallas.gestionar',
            'combustible.ver', 'combustible.crear',
            'neumaticos.ver',
            'ordenes.ver', 'ordenes.gestionar',
            'planes.ver',
            'inventario.ver',
            'compras.ver', 'compras.solicitar',
            'reportes.ver',
            'documentos.ver', 'documentos.subir',
        ],
        'Operador' => [
            'dashboard.ver',
            'equipos.ver',
            'partes.ver', 'partes.crear',
            'fallas.ver', 'fallas.crear',
            'combustible.ver', 'combustible.crear',
            'ordenes.ver',
            'planes.ver',
            'documentos.ver',
        ],
        'Bodeguero' => [
            'dashboard.ver',
            'equipos.ver',
            'fallas.ver',
            'combustible.ver',
            'ordenes.ver',
            'planes.ver',
            'inventario.ver', 'inventario.movimientos',
            'compras.ver', 'compras.solicitar', 'compras.recibir',
            'proveedores.ver',
            'reportes.ver',
            'documentos.ver', 'documentos.subir',
        ],
        'Compras' => [
            'dashboard.ver',
            'equipos.ver',
            'inventario.ver',
            'compras.ver', 'compras.gestionar', 'compras.solicitar', 'compras.emitir_oc',
            'proveedores.ver', 'proveedores.gestionar',
            'reportes.ver',
            'documentos.ver', 'documentos.subir',
        ],
        'Gerencia' => [
            'dashboard.ver',
            'equipos.ver',
            'fallas.ver',
            'ordenes.ver',
            'planes.ver',
            'inventario.ver',
            'compras.ver', 'compras.aprobar',
            'proveedores.ver',
            'reportes.ver',
            'documentos.ver',
        ],
    ];
}

function permisosRolActual(): array {
    $rol = usuarioActual()['rol'] ?? '';
    $matriz = matrizPermisosRoles();
    return $matriz[$rol] ?? [];
}

function puede(string $permiso): bool {
    return in_array($permiso, permisosRolActual(), true);
}

function rutaInicioPorPermisos(): string {
    $mapa = [
        'dashboard.ver' => '/sim-web/dashboard.php',
        'equipos.ver' => '/sim-web/equipos/index.php',
        'partes.ver' => '/sim-web/partes/index.php',
        'fallas.ver' => '/sim-web/fallas/index.php',
        'combustible.ver' => '/sim-web/combustible/index.php',
        'ordenes.ver' => '/sim-web/ordenes/kanban.php',
        'planes.ver' => '/sim-web/planes/index.php',
        'inventario.ver' => '/sim-web/inventario/index.php',
        'compras.ver' => '/sim-web/compras/index.php',
        'proveedores.ver' => '/sim-web/proveedores/index.php',
        'reportes.ver' => '/sim-web/reportes/index.php',
        'documentos.ver' => '/sim-web/documentos/index.php',
        'usuarios.gestionar' => '/sim-web/usuarios/index.php',
        'configuracion.ver' => '/sim-web/configuracion/index.php',
    ];

    foreach ($mapa as $permiso => $ruta) {
        if (puede($permiso)) {
            return $ruta;
        }
    }

    return '/sim-web/login.php';
}

function requirePermiso(string $permiso, ?string $redirect = null): void {
    if (!puede($permiso)) {
        flash('danger', 'No tienes permiso para acceder a esta seccion.');
        header('Location: ' . ($redirect ?: rutaInicioPorPermisos()));
        exit;
    }
}

// Utilidades
function h(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function e(?string $val, string $default = '-'): string {
    return h($val ?? $default);
}

function numero(mixed $n, int $decimales = 0): string {
    return number_format((float)($n ?? 0), $decimales, '.', ',');
}

function moneda(mixed $n): string {
    return '$' . number_format((float)($n ?? 0), 2, '.', ',');
}

function generarPasswordTemporal(int $largo = 10): string {
    $alfabeto = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $max = strlen($alfabeto) - 1;
    $password = '';

    for ($i = 0; $i < $largo; $i++) {
        $password .= $alfabeto[random_int(0, $max)];
    }

    return $password;
}

function fechaCorta(?string $fecha): string {
    if (!$fecha) {
        return '-';
    }
    return date('d/m/Y', strtotime($fecha));
}

function fechaHora(?string $fecha): string {
    if (!$fecha) {
        return '-';
    }
    return date('d/m/Y H:i', strtotime($fecha));
}

function hace(?string $fecha): string {
    if (!$fecha) {
        return '-';
    }
    $diff = time() - strtotime($fecha);
    if ($diff < 60) {
        return 'hace ' . $diff . 's';
    }
    if ($diff < 3600) {
        return 'hace ' . round($diff / 60) . 'min';
    }
    if ($diff < 86400) {
        return 'hace ' . round($diff / 3600) . 'h';
    }
    return 'hace ' . round($diff / 86400) . 'd';
}

function limitar(?string $texto, int $max = 40): string {
    if ($texto === null) {
        return '';
    }
    return mb_strlen($texto) > $max ? mb_substr($texto, 0, $max) . '...' : $texto;
}

// Badges HTML
function badgePrioridad(?string $prioridad): string {
    if (!$prioridad) {
        return "<span class='badge-gray badge'>-</span>";
    }
    $clases = ['CRITICA' => 'badge-red', 'ALTA' => 'badge-red', 'MEDIA' => 'badge-orange', 'BAJA' => 'badge-gray'];
    $clase = $clases[$prioridad] ?? 'badge-gray';
    return "<span class='badge {$clase}'>" . h($prioridad) . "</span>";
}

function badgeEstadoFalla(?string $estado): string {
    if (!$estado) {
        return "<span class='badge badge-gray'>-</span>";
    }
    $clases = [
        'ABIERTA' => 'badge-blue',
        'EN_PROCESO' => 'badge-orange',
        'RESUELTA' => 'badge-green',
        'CERRADA' => 'badge-gray',
        'CANCELADA' => 'badge-gray',
        'PENDIENTE' => 'badge-gray',
        'COMPLETADA' => 'badge-green',
    ];
    $clase = $clases[$estado] ?? 'badge-gray';
    return "<span class='badge {$clase}'>" . h(str_replace('_', ' ', $estado)) . "</span>";
}

function badgeEstadoOT(?string $estado): string {
    if (!$estado) {
        return "<span class='badge badge-gray'>-</span>";
    }
    $clases = [
        'PENDIENTE' => 'badge-gray',
        'EN_PROCESO' => 'badge-orange',
        'PAUSADA' => 'badge-purple',
        'COMPLETADA' => 'badge-green',
        'CANCELADA' => 'badge-gray',
    ];
    $clase = $clases[$estado] ?? 'badge-gray';
    return "<span class='badge {$clase}'>" . h(str_replace('_', ' ', $estado)) . "</span>";
}

function badgeEstadoEquipo(?string $estado): string {
    if (!$estado) {
        return "<span class='badge badge-gray'>-</span>";
    }
    $clases = ['OPERATIVO' => 'badge-green', 'EN_MANTENIMIENTO' => 'badge-orange', 'STAND_BY' => 'badge-gray', 'BAJA' => 'badge-red'];
    $clase = $clases[$estado] ?? 'badge-gray';
    return "<span class='badge {$clase}'>" . h(str_replace('_', ' ', $estado)) . "</span>";
}

function badgeStock(?string $estado): string {
    if (!$estado) {
        return "<span class='badge badge-gray'>-</span>";
    }
    $clases = ['NORMAL' => 'badge-green', 'BAJO' => 'badge-orange', 'CRITICO' => 'badge-red', 'AGOTADO' => 'badge-red'];
    $clase = $clases[$estado] ?? 'badge-gray';
    return "<span class='badge {$clase}'>" . h($estado) . "</span>";
}

function estadoStock(float $actual, float $minimo, float $maximo): string {
    if ($actual <= 0) {
        return 'AGOTADO';
    }
    if ($actual <= $minimo) {
        return 'CRITICO';
    }
    if ($actual <= $minimo * 1.5) {
        return 'BAJO';
    }
    return 'NORMAL';
}

function estadoMantenimiento(?float $horasHasta): string {
    if ($horasHasta === null) {
        return 'SIN_PLAN';
    }
    if ($horasHasta < 0) {
        return 'VENCIDO';
    }
    if ($horasHasta < 50) {
        return 'CRITICO';
    }
    if ($horasHasta < 150) {
        return 'PROXIMO';
    }
    return 'AL_DIA';
}

function badgeMantenimiento(string $estado): string {
    $colores = ['VENCIDO' => 'danger', 'CRITICO' => 'warning', 'PROXIMO' => 'info', 'AL_DIA' => 'success', 'SIN_PLAN' => 'secondary'];
    $color = $colores[$estado] ?? 'secondary';
    return "<span class='badge bg-{$color}'>" . h(str_replace('_', ' ', $estado)) . "</span>";
}

// Flash messages
function flash(string $tipo, string $mensaje): void {
    $_SESSION['flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

function mostrarFlash(): string {
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $iconos = ['success' => 'check-circle', 'danger' => 'x-circle', 'warning' => 'exclamation-triangle', 'info' => 'info-circle'];
    $icono = $iconos[$flash['tipo']] ?? 'info-circle';
    return "<div class='alert alert-{$flash['tipo']} alert-dismissible fade show mb-3'>
        <i class='bi bi-{$icono} me-2'></i>" . h($flash['mensaje']) . "
        <button type='button' class='btn-close' data-bs-dismiss='alert'></button>
    </div>";
}

// Paginacion
function paginacion(int $total, int $porPagina, int $pagina, string $url): string {
    $totalPags = (int)ceil($total / $porPagina);
    if ($totalPags <= 1) {
        return '';
    }
    $html = "<nav><ul class='pagination pagination-sm mb-0'>";
    for ($i = 1; $i <= $totalPags; $i++) {
        $active = $i === $pagina ? 'active' : '';
        $html .= "<li class='page-item {$active}'><a class='page-link' href='{$url}&pagina={$i}'>{$i}</a></li>";
    }
    $html .= "</ul></nav>";
    return $html;
}

// CSRF
function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return "<input type='hidden' name='csrf_token' value='" . csrfToken() . "'>";
}

function verificarCsrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? null)) {
            http_response_code(403);
            die('Token de seguridad invalido. Recarga la pagina e intenta de nuevo.');
        }
    }
}

// Inventario
function snapshotInventario(int $repuestoId, int $bodegaId = 1): array {
    $stmtRep = db()->prepare("SELECT id, stock_actual, costo_unitario FROM repuestos WHERE id=?");
    $stmtRep->execute([$repuestoId]);
    $rep = $stmtRep->fetch();
    if (!$rep) {
        throw new RuntimeException('Repuesto no encontrado.');
    }

    $stmtInv = db()->prepare("SELECT cantidad, reservado FROM inventario WHERE repuesto_id=? AND bodega_id=? LIMIT 1");
    $stmtInv->execute([$repuestoId, $bodegaId]);
    $inv = $stmtInv->fetch();

    $stockActual = (float)$rep['stock_actual'];
    $reservado = (float)($inv['reservado'] ?? 0);

    return [
        'stock_actual' => $stockActual,
        'reservado' => $reservado,
        'disponible' => max(0, $stockActual - $reservado),
        'costo_unitario' => $rep['costo_unitario'] !== null ? (float)$rep['costo_unitario'] : null,
    ];
}

function reservaNetaReferencia(string $tipoReferencia, int $referenciaId, int $repuestoId, int $bodegaId = 1): float {
    $stmt = db()->prepare("
        SELECT COALESCE(SUM(
            CASE
                WHEN tipo = 'RESERVA' THEN cantidad
                WHEN tipo = 'LIBERACION' THEN -cantidad
                ELSE 0
            END
        ), 0)
        FROM movimientos_inventario
        WHERE tipo_referencia = ?
          AND referencia_id = ?
          AND repuesto_id = ?
          AND bodega_id = ?
    ");
    $stmt->execute([$tipoReferencia, $referenciaId, $repuestoId, $bodegaId]);
    return (float)$stmt->fetchColumn();
}

function registrarMovimientoInventario(
    int $repuestoId,
    string $tipo,
    float $cantidad,
    ?float $costoUnitario,
    ?string $notas,
    int $usuarioId,
    int $bodegaId = 1,
    ?string $tipoReferencia = null,
    ?int $referenciaId = null
): array {
    $tipo = strtoupper(trim($tipo));
    $tiposValidos = ['INGRESO', 'EGRESO', 'AJUSTE', 'RESERVA', 'LIBERACION'];
    if (!in_array($tipo, $tiposValidos, true)) {
        throw new InvalidArgumentException('Tipo de movimiento invalido.');
    }
    if ($cantidad <= 0) {
        throw new InvalidArgumentException('La cantidad debe ser mayor a cero.');
    }

    $pdo = db();
    $ownTransaction = !$pdo->inTransaction();
    if ($ownTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $stmtRep = $pdo->prepare("SELECT id, stock_actual, costo_unitario FROM repuestos WHERE id=? FOR UPDATE");
        $stmtRep->execute([$repuestoId]);
        $rep = $stmtRep->fetch();
        if (!$rep) {
            throw new RuntimeException('Repuesto no encontrado.');
        }

        $stmtInv = $pdo->prepare("SELECT id, cantidad, reservado FROM inventario WHERE repuesto_id=? AND bodega_id=? FOR UPDATE");
        $stmtInv->execute([$repuestoId, $bodegaId]);
        $inv = $stmtInv->fetch();

        $stockActual = (float)$rep['stock_actual'];
        $reservado = (float)($inv['reservado'] ?? 0);
        $disponible = $stockActual - $reservado;
        $nuevoStock = $stockActual;
        $nuevoReservado = $reservado;

        switch ($tipo) {
            case 'INGRESO':
                $nuevoStock += $cantidad;
                break;

            case 'EGRESO':
                if ($cantidad > $disponible) {
                    throw new RuntimeException('Stock insuficiente. Disponible: ' . numero($disponible, 2));
                }
                $nuevoStock -= $cantidad;
                break;

            case 'AJUSTE':
                $nuevoStock = $cantidad;
                if ($nuevoStock < $reservado) {
                    throw new RuntimeException('No se puede ajustar por debajo del stock reservado actual.');
                }
                break;

            case 'RESERVA':
                if ($cantidad > $disponible) {
                    throw new RuntimeException('No hay stock disponible suficiente para reservar. Disponible: ' . numero($disponible, 2));
                }
                $nuevoReservado += $cantidad;
                break;

            case 'LIBERACION':
                if ($cantidad > $reservado) {
                    throw new RuntimeException('No se puede liberar mas de lo reservado actualmente.');
                }
                $nuevoReservado -= $cantidad;
                break;
        }

        $saldo = max(0, $nuevoStock - $nuevoReservado);
        $costoCalculado = null;
        if ($costoUnitario !== null && $tipo !== 'AJUSTE') {
            $costoCalculado = $cantidad * $costoUnitario;
        }

        $pdo->prepare("
            INSERT INTO movimientos_inventario
            (repuesto_id, bodega_id, tipo, cantidad, costo_unitario, costo_total, saldo, tipo_referencia, referencia_id, notas, usuario_id, sincronizado)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,1)
        ")->execute([
            $repuestoId,
            $bodegaId,
            $tipo,
            $cantidad,
            $costoUnitario,
            $costoCalculado,
            $saldo,
            $tipoReferencia,
            $referenciaId,
            $notas,
            $usuarioId,
        ]);

        if ($inv) {
            $pdo->prepare("
                UPDATE inventario
                SET cantidad=?, reservado=?, actualizado_en=CURRENT_TIMESTAMP
                WHERE id=?
            ")->execute([$nuevoStock, $nuevoReservado, $inv['id']]);
        } else {
            $pdo->prepare("
                INSERT INTO inventario (repuesto_id, bodega_id, cantidad, reservado, actualizado_en)
                VALUES (?,?,?,?,CURRENT_TIMESTAMP)
            ")->execute([$repuestoId, $bodegaId, $nuevoStock, $nuevoReservado]);
        }

        if ($costoUnitario !== null && in_array($tipo, ['INGRESO', 'AJUSTE'], true)) {
            $pdo->prepare("UPDATE repuestos SET stock_actual=?, costo_unitario=? WHERE id=?")
                ->execute([$nuevoStock, $costoUnitario, $repuestoId]);
        } else {
            $pdo->prepare("UPDATE repuestos SET stock_actual=? WHERE id=?")
                ->execute([$nuevoStock, $repuestoId]);
        }

        if ($ownTransaction) {
            $pdo->commit();
        }

        return [
            'stock_actual' => $nuevoStock,
            'reservado' => $nuevoReservado,
            'disponible' => $saldo,
        ];
    } catch (Throwable $e) {
        if ($ownTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function liberarReservaReferenciaRepuesto(
    string $tipoReferencia,
    int $referenciaId,
    int $repuestoId,
    float $cantidad,
    int $usuarioId,
    int $bodegaId = 1,
    ?string $notas = null
): float {
    $pendiente = reservaNetaReferencia($tipoReferencia, $referenciaId, $repuestoId, $bodegaId);
    $aLiberar = min($pendiente, $cantidad);

    if ($aLiberar > 0) {
        registrarMovimientoInventario(
            $repuestoId,
            'LIBERACION',
            $aLiberar,
            null,
            $notas,
            $usuarioId,
            $bodegaId,
            $tipoReferencia,
            $referenciaId
        );
    }

    return $aLiberar;
}

function liberarReservasPendientes(
    string $tipoReferencia,
    int $referenciaId,
    int $usuarioId,
    int $bodegaId = 1,
    ?string $notas = null
): int {
    $stmt = db()->prepare("
        SELECT repuesto_id,
               SUM(
                   CASE
                       WHEN tipo = 'RESERVA' THEN cantidad
                       WHEN tipo = 'LIBERACION' THEN -cantidad
                       ELSE 0
                   END
               ) AS pendiente
        FROM movimientos_inventario
        WHERE tipo_referencia = ?
          AND referencia_id = ?
          AND bodega_id = ?
          AND repuesto_id IS NOT NULL
        GROUP BY repuesto_id
        HAVING pendiente > 0
    ");
    $stmt->execute([$tipoReferencia, $referenciaId, $bodegaId]);

    $liberados = 0;
    foreach ($stmt->fetchAll() as $row) {
        registrarMovimientoInventario(
            (int)$row['repuesto_id'],
            'LIBERACION',
            (float)$row['pendiente'],
            null,
            $notas,
            $usuarioId,
            $bodegaId,
            $tipoReferencia,
            $referenciaId
        );
        $liberados++;
    }

    return $liberados;
}

function recalcularCostosOrdenTrabajo(int $ordenTrabajoId): void {
    $stmt = db()->prepare("
        SELECT COALESCE(costo_mano_obra, 0) AS costo_mano_obra
        FROM ordenes_trabajo
        WHERE id = ?
    ");
    $stmt->execute([$ordenTrabajoId]);
    $ot = $stmt->fetch();
    if (!$ot) {
        return;
    }

    $stmtMat = db()->prepare("SELECT COALESCE(SUM(costo_total), 0) FROM materiales_ordenes_trabajo WHERE orden_trabajo_id=?");
    $stmtMat->execute([$ordenTrabajoId]);
    $costoMateriales = (float)$stmtMat->fetchColumn();
    $costoMano = (float)$ot['costo_mano_obra'];

    db()->prepare("
        UPDATE ordenes_trabajo
        SET costo_materiales=?, costo_total=?, actualizado_en=NOW()
        WHERE id=?
    ")->execute([$costoMateriales, $costoMateriales + $costoMano, $ordenTrabajoId]);
}

function assetUrl(string $ruta): string {
    return '/sim-web/' . ltrim(str_replace('\\', '/', $ruta), '/');
}

function guardarArchivosSubidos(string $campo, string $subcarpeta, array $extPermitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf']): array {
    if (empty($_FILES[$campo])) {
        return [];
    }

    $archivos = $_FILES[$campo];
    $nombres = is_array($archivos['name']) ? $archivos['name'] : [$archivos['name']];
    $tmpNames = is_array($archivos['tmp_name']) ? $archivos['tmp_name'] : [$archivos['tmp_name']];
    $errores = is_array($archivos['error']) ? $archivos['error'] : [$archivos['error']];
    $tamanos = is_array($archivos['size']) ? $archivos['size'] : [$archivos['size']];

    $baseDir = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $subcarpeta;
    if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
        throw new RuntimeException('No se pudo preparar la carpeta de subidas.');
    }

    $guardados = [];
    foreach ($nombres as $idx => $nombreOriginal) {
        if (($errores[$idx] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if (($errores[$idx] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Hubo un problema al subir uno de los archivos.');
        }
        if (($tamanos[$idx] ?? 0) > 8 * 1024 * 1024) {
            throw new RuntimeException('Cada archivo debe pesar menos de 8 MB.');
        }

        $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
        if (!in_array($extension, $extPermitidas, true)) {
            throw new RuntimeException('Tipo de archivo no permitido: ' . $nombreOriginal);
        }

        $nombreFinal = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
        $destino = $baseDir . DIRECTORY_SEPARATOR . $nombreFinal;

        if (!move_uploaded_file($tmpNames[$idx], $destino)) {
            throw new RuntimeException('No se pudo guardar el archivo subido.');
        }

        $guardados[] = 'uploads/' . trim($subcarpeta, '/\\') . '/' . $nombreFinal;
    }

    return $guardados;
}

function estimarGalonesEsperados(int $equipoId): ?float {
    $stmt = db()->prepare("
        SELECT AVG(t.galones)
        FROM (
            SELECT galones
            FROM registros_combustible
            WHERE equipo_id = ?
            ORDER BY fecha DESC, id DESC
            LIMIT 5
        ) t
    ");
    $stmt->execute([$equipoId]);
    $valor = $stmt->fetchColumn();
    return $valor !== null ? (float)$valor : null;
}

function registrarAbastecimientoCombustible(array $data, int $usuarioId): int {
    $equipoId = (int)($data['equipo_id'] ?? 0);
    $operadorId = (int)($data['operador_id'] ?? 0) ?: $usuarioId;
    $fecha = $data['fecha'] ?? date('Y-m-d');
    $turno = strtoupper($data['turno'] ?? 'DIA');
    $tipo = strtoupper($data['tipo_combustible'] ?? 'DIESEL');
    $galones = (float)($data['galones'] ?? 0);
    $precio = ($data['precio_unitario'] ?? null) !== null && $data['precio_unitario'] !== '' ? (float)$data['precio_unitario'] : null;
    $horometro = ($data['horometro'] ?? null) !== null && $data['horometro'] !== '' ? (float)$data['horometro'] : null;
    $odometro = ($data['odometro'] ?? null) !== null && $data['odometro'] !== '' ? (float)$data['odometro'] : null;
    $esperado = ($data['galones_esperados'] ?? null) !== null && $data['galones_esperados'] !== '' ? (float)$data['galones_esperados'] : null;
    $proveedor = trim((string)($data['proveedor'] ?? '')) ?: null;
    $factura = trim((string)($data['numero_factura'] ?? '')) ?: null;
    $notas = trim((string)($data['notas'] ?? '')) ?: null;

    if (!$equipoId) {
        throw new InvalidArgumentException('El equipo es obligatorio para registrar combustible.');
    }
    if ($galones <= 0) {
        throw new InvalidArgumentException('Los galones deben ser mayores a cero.');
    }
    if (!in_array($turno, ['DIA', 'NOCHE'], true)) {
        $turno = 'DIA';
    }
    if (!in_array($tipo, ['DIESEL', 'GASOLINA', 'GAS'], true)) {
        $tipo = 'DIESEL';
    }

    if ($esperado === null) {
        $esperado = estimarGalonesEsperados($equipoId);
    }

    $costoTotal = $precio !== null ? round($galones * $precio, 2) : null;
    $variacion = ($esperado !== null && $esperado > 0)
        ? round((($galones - $esperado) / $esperado) * 100, 2)
        : null;

    $pdo = db();
    $ownTransaction = !$pdo->inTransaction();
    if ($ownTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $pdo->prepare("
            INSERT INTO registros_combustible
                (equipo_id, operador_id, fecha, turno, tipo_combustible, galones,
                 precio_unitario, costo_total, horometro, odometro,
                 galones_esperados, variacion, proveedor, numero_factura,
                 notas, sincronizado, creado_en, actualizado_en)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,NOW(),NOW())
        ")->execute([
            $equipoId,
            $operadorId,
            $fecha,
            $turno,
            $tipo,
            $galones,
            $precio,
            $costoTotal,
            $horometro,
            $odometro,
            $esperado,
            $variacion,
            $proveedor,
            $factura,
            $notas,
        ]);

        if ($horometro !== null) {
            $pdo->prepare("UPDATE equipos SET horometro_actual = GREATEST(horometro_actual, ?) WHERE id=?")
                ->execute([$horometro, $equipoId]);
        }
        if ($odometro !== null) {
            $pdo->prepare("UPDATE equipos SET odometro_actual = GREATEST(odometro_actual, ?) WHERE id=?")
                ->execute([$odometro, $equipoId]);
        }

        $registroId = (int)$pdo->lastInsertId();

        if ($ownTransaction) {
            $pdo->commit();
        }

        return $registroId;
    } catch (Throwable $e) {
        if ($ownTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function normalizarFechaHoraLocal(?string $valor): ?string {
    $valor = trim((string)$valor);
    if ($valor === '') {
        return null;
    }

    $timestamp = strtotime(str_replace('T', ' ', $valor));
    return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
}

function crearNotificacionSiNoExiste(
    int $usuarioId,
    string $tipo,
    string $titulo,
    string $mensaje,
    ?string $tipoReferencia = null,
    ?int $referenciaId = null,
    int $bloqueoHoras = 12
): bool {
    $desde = date('Y-m-d H:i:s', time() - max(1, $bloqueoHoras) * 3600);
    $stmt = db()->prepare("
        SELECT id
        FROM notificaciones
        WHERE usuario_id = ?
          AND tipo = ?
          AND COALESCE(tipo_referencia, '') = COALESCE(?, '')
          AND COALESCE(referencia_id, 0) = COALESCE(?, 0)
          AND creado_en >= ?
        LIMIT 1
    ");
    $stmt->execute([$usuarioId, $tipo, $tipoReferencia, $referenciaId, $desde]);
    if ($stmt->fetchColumn()) {
        return false;
    }

    db()->prepare("
        INSERT INTO notificaciones (usuario_id, tipo, titulo, mensaje, tipo_referencia, referencia_id)
        VALUES (?,?,?,?,?,?)
    ")->execute([$usuarioId, $tipo, $titulo, $mensaje, $tipoReferencia, $referenciaId]);

    return true;
}

function obtenerUsuariosIdsPorRoles(array $roles): array {
    $roles = array_values(array_unique(array_filter(array_map('trim', $roles))));
    if (!$roles) {
        return [];
    }

    $placeholders = implode(',', array_fill(0, count($roles), '?'));
    $stmt = db()->prepare("
        SELECT DISTINCT u.id
        FROM usuarios u
        INNER JOIN roles r ON r.id = u.rol_id
        WHERE u.activo = 1
          AND r.nombre IN ($placeholders)
    ");
    $stmt->execute($roles);

    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function guardarTareasPlanMantenimiento(int $planId, array $tareas): void {
    db()->prepare("DELETE FROM tareas_plan_mantenimiento WHERE plan_id=?")->execute([$planId]);

    $insert = db()->prepare("
        INSERT INTO tareas_plan_mantenimiento
            (plan_id, tarea, descripcion, minutos_estimados, repuesto_id, repuesto_cantidad, orden)
        VALUES (?,?,?,?,?,?,?)
    ");

    $orden = 1;
    foreach ($tareas as $tarea) {
        $titulo = trim((string)($tarea['tarea'] ?? ''));
        $descripcion = trim((string)($tarea['descripcion'] ?? '')) ?: null;
        $minutos = ($tarea['minutos_estimados'] ?? '') !== '' ? (int)$tarea['minutos_estimados'] : null;
        $repuestoId = (int)($tarea['repuesto_id'] ?? 0) ?: null;
        $cantidad = ($tarea['repuesto_cantidad'] ?? '') !== '' ? (float)$tarea['repuesto_cantidad'] : null;

        if ($titulo === '') {
            continue;
        }

        $insert->execute([$planId, $titulo, $descripcion, $minutos, $repuestoId, $cantidad, $orden]);
        $orden++;
    }
}

function ejecutarPlanMantenimiento(int $planId, int $usuarioId, int $bodegaId = 1): array {
    $pdo = db();
    $stmtPlan = $pdo->prepare("
        SELECT pm.*, e.nombre AS equipo_nombre, e.codigo_interno, e.horometro_actual, e.odometro_actual
        FROM planes_mantenimiento pm
        INNER JOIN equipos e ON e.id = pm.equipo_id
        WHERE pm.id = ?
        LIMIT 1
    ");
    $stmtPlan->execute([$planId]);
    $plan = $stmtPlan->fetch();

    if (!$plan) {
        throw new RuntimeException('El plan preventivo no existe o no tiene un equipo asociado.');
    }

    $ownTransaction = !$pdo->inTransaction();
    if ($ownTransaction) {
        $pdo->beginTransaction();
    }

    try {
        $ultimo = $pdo->query("
            SELECT MAX(CAST(SUBSTRING(codigo, 4) AS UNSIGNED))
            FROM ordenes_trabajo
            WHERE codigo LIKE 'OT-%'
        ")->fetchColumn();
        $codigo = 'OT-' . str_pad(((int)$ultimo) + 1, 4, '0', STR_PAD_LEFT);

        $pdo->prepare("
            INSERT INTO ordenes_trabajo
                (codigo, equipo_id, plan_mantenimiento_id, tipo, prioridad, titulo, descripcion,
                 creado_por_id, estado, horas_estimadas, sincronizado, creado_en, actualizado_en)
            VALUES (?,?,?,'PREVENTIVO','MEDIA',?,?,?,?,?,1,NOW(),NOW())
        ")->execute([
            $codigo,
            $plan['equipo_id'],
            $planId,
            'Mantenimiento Preventivo: ' . $plan['nombre'],
            $plan['descripcion'],
            $usuarioId,
            'PENDIENTE',
            $plan['horas_estimadas'],
        ]);

        $ordenTrabajoId = (int)$pdo->lastInsertId();

        $stmtTareas = $pdo->prepare("
            SELECT *
            FROM tareas_plan_mantenimiento
            WHERE plan_id = ?
            ORDER BY orden, id
        ");
        $stmtTareas->execute([$planId]);
        $tareas = $stmtTareas->fetchAll();

        if ($tareas) {
            $insertChecklist = $pdo->prepare("
                INSERT INTO checklists_ordenes_trabajo (orden_trabajo_id, tarea, notas, orden)
                VALUES (?,?,?,?)
            ");

            foreach ($tareas as $tarea) {
                $notas = [];
                if (!empty($tarea['descripcion'])) {
                    $notas[] = trim((string)$tarea['descripcion']);
                }
                if (!empty($tarea['minutos_estimados'])) {
                    $notas[] = 'Estimado: ' . (int)$tarea['minutos_estimados'] . ' min';
                }

                $insertChecklist->execute([
                    $ordenTrabajoId,
                    $tarea['tarea'],
                    $notas ? implode(' | ', $notas) : null,
                    (int)$tarea['orden'],
                ]);
            }
        }

        $repuestosPlan = [];
        foreach ($tareas as $tarea) {
            $repuestoId = (int)($tarea['repuesto_id'] ?? 0);
            $cantidad = (float)($tarea['repuesto_cantidad'] ?? 0);
            if ($repuestoId > 0 && $cantidad > 0) {
                $repuestosPlan[$repuestoId] = ($repuestosPlan[$repuestoId] ?? 0) + $cantidad;
            }
        }

        $warnings = [];
        foreach ($repuestosPlan as $repuestoId => $cantidad) {
            try {
                registrarMovimientoInventario(
                    (int)$repuestoId,
                    'RESERVA',
                    (float)$cantidad,
                    null,
                    'Reserva preventiva generada desde el plan ' . $plan['nombre'],
                    $usuarioId,
                    $bodegaId,
                    'ORDEN_TRABAJO',
                    $ordenTrabajoId
                );
            } catch (Throwable $e) {
                $warnings[] = 'No se pudo reservar el repuesto #' . $repuestoId . ': ' . $e->getMessage();
            }
        }

        $proximoVencimiento = null;
        if (!empty($plan['intervalo_dias'])) {
            $proximoVencimiento = date('Y-m-d H:i:s', strtotime('+' . (int)$plan['intervalo_dias'] . ' days'));
        }

        $proximoHorometro = null;
        if (!empty($plan['intervalo_horas'])) {
            $proximoHorometro = (float)$plan['horometro_actual'] + (float)$plan['intervalo_horas'];
        }

        $proximoKm = null;
        if (!empty($plan['intervalo_km'])) {
            $proximoKm = (float)$plan['odometro_actual'] + (float)$plan['intervalo_km'];
        }

        $pdo->prepare("
            UPDATE planes_mantenimiento
            SET ultima_ejecucion = NOW(),
                proximo_vencimiento = ?,
                proximo_horometro = ?,
                proximo_km = ?,
                actualizado_en = NOW()
            WHERE id = ?
        ")->execute([$proximoVencimiento, $proximoHorometro, $proximoKm, $planId]);

        $pdo->prepare("
            UPDATE equipos
            SET horometro_ultimo_servicio = horometro_actual,
                actualizado_en = NOW()
            WHERE id = ?
        ")->execute([$plan['equipo_id']]);

        if ($ownTransaction) {
            $pdo->commit();
        }

        return [
            'codigo' => $codigo,
            'orden_id' => $ordenTrabajoId,
            'warnings' => $warnings,
            'plan' => $plan,
        ];
    } catch (Throwable $e) {
        if ($ownTransaction && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function generarAlertasAutomaticas(): void {
    $supervisores = obtenerUsuariosIdsPorRoles(['Admin', 'Supervisor']);
    $bodegaCompras = obtenerUsuariosIdsPorRoles(['Admin', 'Supervisor', 'Bodeguero', 'Compras']);

    if ($supervisores) {
        $diasAviso = 3;
        $stmtCfg = db()->prepare("SELECT valor FROM configuracion_sistema WHERE clave = ? LIMIT 1");
        $stmtCfg->execute(['mantenimiento_preventivo_dias_aviso']);
        $cfgValor = $stmtCfg->fetchColumn();
        if ($cfgValor !== false && $cfgValor !== null && $cfgValor !== '') {
            $diasAviso = max(1, (int)$cfgValor);
        }

        $stmtPlanes = db()->query("
            SELECT pm.id, pm.nombre, pm.proximo_vencimiento, e.nombre AS equipo
            FROM planes_mantenimiento pm
            INNER JOIN equipos e ON e.id = pm.equipo_id
            WHERE pm.activo = 1
              AND pm.proximo_vencimiento IS NOT NULL
              AND pm.proximo_vencimiento <= DATE_ADD(NOW(), INTERVAL $diasAviso DAY)
            ORDER BY pm.proximo_vencimiento ASC
            LIMIT 25
        ");

        foreach ($stmtPlanes->fetchAll() as $plan) {
            $titulo = 'Preventivo proximo: ' . $plan['equipo'];
            $mensaje = 'El plan "' . $plan['nombre'] . '" vence el ' . fechaHora($plan['proximo_vencimiento']) . '.';
            foreach ($supervisores as $usuarioId) {
                crearNotificacionSiNoExiste((int)$usuarioId, 'PLAN', $titulo, $mensaje, 'PLAN_MANTENIMIENTO', (int)$plan['id'], 12);
            }
        }

        $stmtComb = db()->query("
            SELECT rc.id, rc.variacion, e.nombre AS equipo, rc.fecha
            FROM registros_combustible rc
            INNER JOIN equipos e ON e.id = rc.equipo_id
            WHERE rc.variacion IS NOT NULL
              AND rc.variacion >= 15
              AND rc.fecha >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
            ORDER BY rc.fecha DESC, rc.id DESC
            LIMIT 20
        ");

        foreach ($stmtComb->fetchAll() as $row) {
            $titulo = 'Alerta de combustible: ' . $row['equipo'];
            $mensaje = 'Se detecto una desviacion de ' . numero($row['variacion'], 1) . '% el ' . fechaCorta($row['fecha']) . '.';
            foreach ($supervisores as $usuarioId) {
                crearNotificacionSiNoExiste((int)$usuarioId, 'COMBUSTIBLE', $titulo, $mensaje, 'REGISTRO_COMBUSTIBLE', (int)$row['id'], 12);
            }
        }
    }

    if ($bodegaCompras) {
        $stmtStock = db()->query("
            SELECT
                r.id,
                r.nombre,
                r.codigo,
                r.stock_minimo,
                r.stock_actual,
                COALESCE(i.reservado, 0) AS reservado
            FROM repuestos r
            LEFT JOIN inventario i ON i.repuesto_id = r.id AND i.bodega_id = 1
            WHERE r.stock_minimo > 0
              AND (r.stock_actual - COALESCE(i.reservado, 0)) <= r.stock_minimo
            ORDER BY (r.stock_actual - COALESCE(i.reservado, 0)) ASC
            LIMIT 25
        ");

        foreach ($stmtStock->fetchAll() as $repuesto) {
            $disponible = (float)$repuesto['stock_actual'] - (float)$repuesto['reservado'];
            $titulo = 'Stock bajo: ' . $repuesto['nombre'];
            $mensaje = 'Disponible: ' . numero($disponible, 2) . ' | Minimo: ' . numero($repuesto['stock_minimo'], 2) . '.';
            foreach ($bodegaCompras as $usuarioId) {
                crearNotificacionSiNoExiste((int)$usuarioId, 'STOCK', $titulo, $mensaje, 'REPUESTO', (int)$repuesto['id'], 12);
            }
        }
    }
}

function ejecutarAlertasAutomaticasSiCorresponde(): void {
    if (!isset($_SESSION['ultima_revision_alertas']) || (time() - (int)$_SESSION['ultima_revision_alertas']) > 300) {
        try {
            generarAlertasAutomaticas();
        } catch (Throwable $e) {
            // Evitar que una alerta rompa la navegacion.
        }
        $_SESSION['ultima_revision_alertas'] = time();
    }
}
