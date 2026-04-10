<?php
require_once __DIR__ . '/config.php';
header('Location: ' . (isset($_SESSION['usuario_id']) ? 'dashboard.php' : 'login.php'));
exit;
