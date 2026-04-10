<?php
require_once __DIR__ . '/config.php';

try {
    $pdo = db();

    echo "COLUMNAS DE LA TABLA repuestos:\n";
    $stmt = $pdo->query('DESCRIBE repuestos');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "  {$col['Field']} ({$col['Type']})\n";
    }

    echo "\nCOLUMNAS DE LA TABLA ordenes_trabajo:\n";
    $stmt = $pdo->query('DESCRIBE ordenes_trabajo');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "  {$col['Field']} ({$col['Type']})\n";
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>