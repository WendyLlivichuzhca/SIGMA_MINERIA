<?php
/**
 * SIM Mineria - Configuracion central
 * Editar solo las constantes de la seccion DATABASE antes de subir a cPanel
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'corporat_sigma_db');
define('DB_USER', 'corporat_SIGMA_user');
define('DB_PASS', 'nQI;C5^7D[7vQySk');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME', 'SIM Mineria');
define('APP_VERSION', '1.0');
define('SESSION_NAME', 'sim_session');

date_default_timezone_set('America/Guayaquil');

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Error de conexion a la base de datos']));
        }
    }
    return $pdo;
}

$secureCookie = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $secureCookie,
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_name(SESSION_NAME);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
