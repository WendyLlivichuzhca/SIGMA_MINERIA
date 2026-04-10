<?php
/**
 * Script de prueba para dashboard.php
 * Ejecuta todas las queries sin renderizar HTML
 */

// Simulación de conexión local (para testing)
// En localhost, asumimos que está running con xampp/wamp
// Cambia estos valores según tu setup local

define('DB_HOST', 'localhost');
define('DB_NAME', 'corporat_sigma_db');
define('DB_USER', 'root');  // En local suele ser root
define('DB_PASS', '');      // Sin contraseña en local
define('DB_CHARSET', 'utf8mb4');

// Intentar conectar
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    echo "✓ Conexión a BD ejecutada\n";
} catch (PDOException $e) {
    die("✗ Error de conexión: " . $e->getMessage() . "\n");
}

// Helper
function db() { global $pdo; return $pdo; }

// Test cada query de dashboard.php
$tests = [
    'equiposStats' => "SELECT COUNT(*) AS total, SUM(estado = 'OPERATIVO') AS operativos, SUM(estado = 'EN_MANTENIMIENTO') AS en_mantenimiento, SUM(estado = 'INOPERATIVO') AS inoperativos FROM equipos WHERE activo = 1",

    'fallasStats' => "SELECT SUM(estado = 'ABIERTA') AS abiertas, SUM(estado = 'EN_PROCESO') AS en_proceso FROM reportes_fallas WHERE estado IN ('ABIERTA','EN_PROCESO')",

    'otStats' => "SELECT SUM(estado = 'PENDIENTE') AS pendientes, SUM(estado = 'EN_PROCESO') AS en_proceso FROM ordenes_trabajo WHERE estado IN ('PENDIENTE','EN_PROCESO')",

    'inventStats' => "SELECT SUM(stock_actual = 0) AS agotados FROM repuestos WHERE activo = 1",

    'disponibilidad' => "SELECT ROUND(AVG(disponibilidad), 1) AS pct FROM kpi_diarios WHERE MONTH(fecha) = MONTH(CURDATE()) AND YEAR(fecha) = YEAR(CURDATE()) AND disponibilidad IS NOT NULL",

    'kpiHistorico' => "SELECT fecha, disponibilidad, fallas_reportadas, ordenes_trabajo_cerradas, costo_mantenimiento FROM kpi_diarios ORDER BY fecha DESC LIMIT 30",

    'equiposCriticos' => "SELECT e.id, e.nombre FROM equipos e WHERE e.activo = 1 AND (e.criticidad = 'CRITICA' OR e.estado != 'OPERATIVO') LIMIT 5",
];

foreach ($tests as $nombre => $sql) {
    try {
        $result = db()->query($sql)->fetch();
        echo "✓ $nombre: OK (" . ($result ? count($result) : 0) . " cols)\n";
    } catch (Exception $e) {
        echo "✗ $nombre: " . $e->getMessage() . "\n";
    }
}

echo "\n=== Prueba completada ===\n";
?>
