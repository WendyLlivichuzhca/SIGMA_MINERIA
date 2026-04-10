<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/funciones.php';

if (usuarioLogueado()) {
    header('Location: ' . rutaInicioPorPermisos());
    exit;
}

$mensaje = '';
$mensajeTipo = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    $ultimoIntento = (int)($_SESSION['recuperacion_ultimo_intento'] ?? 0);
    if ($ultimoIntento > 0 && (time() - $ultimoIntento) < 300) {
        $mensajeTipo = 'warning';
        $mensaje = 'Ya registraste una solicitud recientemente. Espera unos minutos antes de intentarlo de nuevo.';
    } else {
        $nombreUsuario = trim($_POST['nombre_usuario'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $detalle = trim($_POST['detalle'] ?? '');

        if ($nombreUsuario === '' || $email === '') {
            $mensajeTipo = 'danger';
            $mensaje = 'Ingresa tu usuario y tu correo registrado para solicitar la recuperacion.';
        } else {
            $stmt = db()->prepare("
                SELECT id, nombre, nombre_usuario, email
                FROM usuarios
                WHERE activo = 1
                  AND nombre_usuario = ?
                  AND email = ?
                LIMIT 1
            ");
            $stmt->execute([$nombreUsuario, $email]);
            $usuario = $stmt->fetch();

            if ($usuario) {
                $destinatarios = obtenerUsuariosIdsPorRoles(['Admin', 'Supervisor']);
                $titulo = 'Solicitud de recuperacion de acceso';
                $mensajeInterno = 'El usuario ' . $usuario['nombre'] . ' (' . $usuario['nombre_usuario'] . ') solicito apoyo para recuperar su acceso.';
                if ($detalle !== '') {
                    $mensajeInterno .= ' Detalle: ' . $detalle;
                }

                foreach ($destinatarios as $usuarioId) {
                    crearNotificacionSiNoExiste(
                        (int)$usuarioId,
                        'ACCESO',
                        $titulo,
                        $mensajeInterno,
                        'USUARIO',
                        (int)$usuario['id'],
                        4
                    );
                }
            }

            $_SESSION['recuperacion_ultimo_intento'] = time();
            $mensajeTipo = 'success';
            $mensaje = 'Si tus datos coinciden con un usuario activo, el equipo administrador ya fue notificado para ayudarte con el acceso.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Acceso - SIM Mineria</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #102a43 0%, #1f4f82 55%, #1c7ed6 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .recover-card {
            width: 100%;
            max-width: 520px;
            border-radius: 1rem;
            border: none;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .35);
        }
    </style>
</head>
<body>
<div class="card recover-card p-4">
    <div class="text-center mb-4">
        <div class="fs-1 text-warning"><i class="bi bi-shield-lock"></i></div>
        <h4 class="fw-bold mt-2 mb-1">Recuperar acceso</h4>
        <p class="text-muted small mb-0">SIM Mineria - Solicitud asistida por administracion</p>
    </div>

    <?php if ($mensaje !== ''): ?>
    <div class="alert alert-<?= h($mensajeTipo) ?> py-2 small">
        <i class="bi bi-info-circle me-1"></i><?= h($mensaje) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="recuperar.php">
        <?= csrfField() ?>
        <div class="mb-3">
            <label class="form-label fw-semibold">Usuario</label>
            <input type="text" name="nombre_usuario" class="form-control" value="<?= h($_POST['nombre_usuario'] ?? '') ?>" placeholder="nombre.usuario" required>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold">Correo registrado</label>
            <input type="email" name="email" class="form-control" value="<?= h($_POST['email'] ?? '') ?>" placeholder="correo@empresa.com" required>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold">Detalle opcional</label>
            <textarea name="detalle" class="form-control" rows="3" placeholder="Ejemplo: no recuerdo mi contrasena o mi usuario fue bloqueado."><?= h($_POST['detalle'] ?? '') ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
            <i class="bi bi-send me-2"></i>Solicitar recuperacion
        </button>
    </form>

    <div class="d-flex justify-content-between align-items-center mt-3 small">
        <span class="text-muted">La solicitud se revisa internamente.</span>
        <a href="login.php" class="text-decoration-none fw-semibold">Volver al login</a>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
