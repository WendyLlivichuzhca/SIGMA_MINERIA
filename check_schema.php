<?php
require_once __DIR__ . '/config.php';

try {
    $pdo = db();
    $stmt = $pdo->query('DESCRIBE equipos');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "COLUMNAS DE LA TABLA equipos:\n";
    foreach ($columns as $col) {
        echo "  {$col['Field']} ({$col['Type']})\n";
    }

    echo "\nCOLUMNAS DE LA TABLA usuarios:\n";
    $stmt = $pdo->query('DESCRIBE usuarios');
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "  {$col['Field']} ({$col['Type']})\n";
    }

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>