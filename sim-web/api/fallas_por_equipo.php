<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';

header('Content-Type: application/json');

if (!usuarioLogueado()) {
    echo json_encode([]);
    exit;
}

$equipoId = (int)($_GET['equipo_id'] ?? 0);
if (!$equipoId) { echo json_encode([]); exit; }

$fallas = db()->prepare("
    SELECT id, codigo, titulo
    FROM reportes_fallas
    WHERE equipo_id = ? AND estado IN ('ABIERTA','EN_PROCESO')
    ORDER BY detectado_en DESC
    LIMIT 20
");
$fallas->execute([$equipoId]);
echo json_encode($fallas->fetchAll());
