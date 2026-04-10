<?php
require_once __DIR__ . '/config.php';

echo "=== VALIDACIÓN DE QUERIES DASHBOARD ===\n\n";

try {
    $pdo = db();

    // Test equipos query
    echo "1. Testing equipos query...\n";
    $stmt = $pdo->query("
        SELECT
            COUNT(*) AS total,
            SUM(estado = 'OPERATIVO') AS operativos,
            SUM(estado = 'EN_MANTENIMIENTO') AS en_mantenimiento,
            SUM(estado = 'BAJA') AS inoperativos,
            SUM(criticidad = 'CRITICA' AND estado != 'BAJA') AS criticos
        FROM equipos WHERE estado != 'BAJA'
    ");
    $result = $stmt->fetch();
    echo "   ✓ Equipos query OK: " . json_encode($result) . "\n\n";

    // Test fallas query
    echo "2. Testing fallas query...\n";
    $stmt = $pdo->query("
        SELECT
            SUM(estado = 'ABIERTA') AS abiertas,
            SUM(estado = 'EN_PROCESO') AS en_proceso,
            SUM(prioridad = 'CRITICA' AND estado IN ('ABIERTA','EN_PROCESO')) AS criticas
        FROM reportes_fallas WHERE estado IN ('ABIERTA','EN_PROCESO')
    ");
    $result = $stmt->fetch();
    echo "   ✓ Fallas query OK: " . json_encode($result) . "\n\n";

    // Test ordenes_trabajo query
    echo "3. Testing ordenes_trabajo query...\n";
    $stmt = $pdo->query("
        SELECT
            SUM(estado = 'PENDIENTE') AS pendientes,
            SUM(estado = 'EN_PROCESO') AS en_proceso
        FROM ordenes_trabajo WHERE estado IN ('PENDIENTE','EN_PROCESO')
    ");
    $result = $stmt->fetch();
    echo "   ✓ Ordenes_trabajo query OK: " . json_encode($result) . "\n\n";

    // Test repuestos query (FIXED)
    echo "4. Testing repuestos query...\n";
    $stmt = $pdo->query("
        SELECT
            SUM(stock_actual = 0) AS agotados,
            SUM(stock_actual > 0 AND stock_actual <= stock_minimo) AS criticos
        FROM repuestos
    ");
    $result = $stmt->fetch();
    echo "   ✓ Repuestos query OK: " . json_encode($result) . "\n\n";

    echo "=== TODAS LAS QUERIES SON VÁLIDAS ===\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>