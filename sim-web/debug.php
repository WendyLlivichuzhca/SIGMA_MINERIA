<?php
/**
 * debug.php - Diagnóstico simple para SIM Minería
 * Sube este archivo a public_html/sim-web/debug.php y accede a:
 * https://corporativvqbank.com/sim-web/debug.php
 */

echo "<pre>\n";
echo "=== DIAGNÓSTICO SIM MINERÍA ===\n\n";

// 1. Verificar archivos básicos
echo "1. ARCHIVOS:\n";
$files = ['config.php', 'funciones.php', 'includes/head.php', 'includes/sidebar.php', 'includes/topbar.php', 'includes/footer.php'];
foreach ($files as $f) {
    $path = __DIR__ . '/' . $f;
    echo "   $f: " . (file_exists($path) ? "✓" : "✗ NO EXISTE") . "\n";
}

// 2. Verificar conexión BD
echo "\n2. CONEXIÓN BASE DE DATOS:\n";
try {
    require_once __DIR__ . '/config.php';
    $pdo = db();
    echo "   ✓ Conexión exitosa\n";

    // Test simple query
    $result = $pdo->query("SELECT 1 as test")->fetch();
    echo "   ✓ Query básica funciona: " . $result['test'] . "\n";

} catch (Exception $e) {
    echo "   ✗ ERROR: " . $e->getMessage() . "\n";
}

// 3. Verificar tablas
echo "\n3. TABLAS EXISTENTES:\n";
$tables = ['equipos', 'reportes_fallas', 'ordenes_trabajo', 'kpi_diarios', 'usuarios'];
foreach ($tables as $table) {
    try {
        $pdo->query("SELECT 1 FROM $table LIMIT 1");
        echo "   ✓ $table\n";
    } catch (Exception $e) {
        echo "   ✗ $table: " . $e->getMessage() . "\n";
    }
}

// 4. Verificar funciones
echo "\n4. FUNCIONES:\n";
try {
    require_once __DIR__ . '/funciones.php';
    echo "   ✓ funciones.php cargado\n";

    // Test funciones básicas
    echo "   ✓ h(): " . h("test") . "\n";
    echo "   ✓ numero(): " . numero(1234.56) . "\n";

} catch (Exception $e) {
    echo "   ✗ funciones.php: " . $e->getMessage() . "\n";
}

// 5. Verificar sesión
echo "\n5. SESIÓN:\n";
session_start();
echo "   Session ID: " . session_id() . "\n";
echo "   Usuario ID: " . ($_SESSION['usuario_id'] ?? 'no hay') . "\n";
echo "   Usuario: " . (isset($_SESSION['usuario']) ? json_encode($_SESSION['usuario']) : 'no hay') . "\n";

// 6. Test queries del dashboard
echo "\n6. QUERIES DEL DASHBOARD:\n";
$queries = [
    'equipos' => "SELECT COUNT(*) as total FROM equipos WHERE activo=1",
    'fallas' => "SELECT COUNT(*) as total FROM reportes_fallas WHERE estado IN ('ABIERTA','EN_PROCESO')",
    'ots' => "SELECT COUNT(*) as total FROM ordenes_trabajo WHERE estado IN ('PENDIENTE','EN_PROCESO')",
    'kpi' => "SELECT COUNT(*) as total FROM kpi_diarios",
];

foreach ($queries as $name => $sql) {
    try {
        $result = $pdo->query($sql)->fetch();
        echo "   ✓ $name: " . $result['total'] . " registros\n";
    } catch (Exception $e) {
        echo "   ✗ $name: " . $e->getMessage() . "\n";
    }
}

echo "\n=== FIN DEL DIAGNÓSTICO ===\n";
echo "\nSi ves algún ✗ arriba, ese es el problema.\n";
echo "Copia todo este texto y pégalo en la conversación.\n";
echo "</pre>\n";
?>