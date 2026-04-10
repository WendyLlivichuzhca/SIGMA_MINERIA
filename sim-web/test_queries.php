<?php
/**
 * test_queries.php - Test de las queries corregidas del dashboard
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/funciones.php';

echo "<pre>\n";
echo "=== TEST DE QUERIES CORREGIDAS ===\n\n";

try {
    // Test 1: equiposStats
    echo "1. equiposStats:\n";
    $equiposStats = db()->query("
        SELECT
            COUNT(*) AS total,
            SUM(estado = 'OPERATIVO') AS operativos,
            SUM(estado = 'EN_MANTENIMIENTO') AS en_mantenimiento,
            SUM(estado = 'BAJA') AS inoperativos,
            SUM(criticidad = 'CRITICA' AND estado != 'BAJA') AS criticos
        FROM equipos WHERE estado != 'BAJA'
    ")->fetch();
    echo "   ✓ OK: " . json_encode($equiposStats) . "\n\n";

    // Test 2: equiposCriticos
    echo "2. equiposCriticos:\n";
    $equiposCriticos = db()->query("
        SELECT e.id, e.nombre, e.estado, e.criticidad
        FROM equipos e
        WHERE e.estado != 'BAJA' AND (e.criticidad = 'CRITICA' OR e.estado != 'OPERATIVO')
        ORDER BY FIELD(e.estado,'BAJA','EN_MANTENIMIENTO','STAND_BY','OPERATIVO')
        LIMIT 3
    ")->fetchAll();
    echo "   ✓ OK: " . count($equiposCriticos) . " equipos críticos\n\n";

    // Test 3: inventStats (asumiendo que repuestos tiene activo)
    echo "3. inventStats:\n";
    $inventStats = db()->query("
        SELECT
            SUM(stock_actual = 0) AS agotados,
            SUM(stock_actual > 0 AND stock_actual <= stock_minimo) AS criticos
        FROM repuestos WHERE activo = 1
    ")->fetch();
    echo "   ✓ OK: " . json_encode($inventStats) . "\n\n";

    echo "=== TODAS LAS QUERIES FUNCIONAN ===\n";

} catch (Exception $e) {
    echo "✗ ERROR: " . $e->getMessage() . "\n";
}

echo "</pre>\n";
?>