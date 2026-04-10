<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/funciones.php';

if (usuarioLogueado()) {
    header('Location: ' . rutaInicioPorPermisos());
    exit;
}

$error = '';
$bloqueadoHasta = (int)($_SESSION['login_bloqueado_hasta'] ?? 0);

if ($bloqueadoHasta > time()) {
    $segundos = $bloqueadoHasta - time();
    $error = 'Demasiados intentos fallidos. Intenta otra vez en ' . ceil($segundos / 60) . ' minuto(s).';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();

    if ($bloqueadoHasta > time()) {
        $segundos = $bloqueadoHasta - time();
        $error = 'Demasiados intentos fallidos. Intenta otra vez en ' . ceil($segundos / 60) . ' minuto(s).';
    } else {
        $nombreUsuario = trim($_POST['nombre_usuario'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($nombreUsuario !== '' && $password !== '') {
            $stmt = db()->prepare("
                SELECT u.*, r.nombre AS rol
                FROM usuarios u
                LEFT JOIN roles r ON u.rol_id = r.id
                WHERE u.nombre_usuario = ? AND u.activo = 1
                LIMIT 1
            ");
            $stmt->execute([$nombreUsuario]);
            $usuario = $stmt->fetch();

            if ($usuario && password_verify($password, $usuario['password'])) {
                session_regenerate_id(true);
                unset($_SESSION['login_intentos'], $_SESSION['login_bloqueado_hasta']);

                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario'] = [
                    'id' => $usuario['id'],
                    'nombre' => $usuario['nombre'],
                    'nombre_usuario' => $usuario['nombre_usuario'],
                    'email' => $usuario['email'],
                    'rol' => $usuario['rol'],
                    'rol_id' => $usuario['rol_id'],
                ];
                $_SESSION['ultimo_login'] = date('Y-m-d H:i:s');

                header('Location: ' . rutaInicioPorPermisos());
                exit;
            }

            $intentos = ((int)($_SESSION['login_intentos'] ?? 0)) + 1;
            if ($intentos >= 5) {
                $_SESSION['login_intentos'] = 0;
                $_SESSION['login_bloqueado_hasta'] = time() + 600;
                $error = 'Demasiados intentos fallidos. El acceso se bloqueo por 10 minutos.';
            } else {
                $_SESSION['login_intentos'] = $intentos;
                $restantes = 5 - $intentos;
                $error = 'Usuario o contrasena incorrectos. Intentos restantes antes del bloqueo: ' . $restantes . '.';
            }
        } else {
            $error = 'Por favor ingresa usuario y contrasena.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesion - SIM Mineria</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #1a237e 0%, #283593 60%, #1565c0 100%);
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            width: 100%;
            max-width: 430px;
            border-radius: 1rem;
            border: none;
            box-shadow: 0 20px 60px rgba(0, 0, 0, .4);
        }
        .logo-icon {
            font-size: 2.8rem;
            color: #ffd600;
        }
    </style>
</head>
<body>
<div class="card login-card p-4">
    <div class="text-center mb-4">
        <div class="logo-icon"><i class="bi bi-gear-wide-connected"></i></div>
        <h4 class="fw-bold mt-2 mb-0">SIM Mineria</h4>
        <p class="text-muted small">Sistema Integral de Mantenimiento</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger py-2 small">
        <i class="bi bi-exclamation-circle me-1"></i><?= h($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="login.php">
        <?= csrfField() ?>
        <div class="mb-3">
            <label class="form-label fw-semibold">Usuario</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-person"></i></span>
                <input type="text" name="nombre_usuario" class="form-control" value="<?= h($_POST['nombre_usuario'] ?? '') ?>" placeholder="nombre.usuario" autofocus required>
            </div>
        </div>
        <div class="mb-3">
            <label class="form-label fw-semibold">Contrasena</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-lock"></i></span>
                <input type="password" name="password" class="form-control" placeholder="........" required>
                <button class="btn btn-outline-secondary" type="button" onclick="const i=this.previousElementSibling;i.type=i.type==='password'?'text':'password'">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>
        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
            <i class="bi bi-box-arrow-in-right me-2"></i>Ingresar al sistema
        </button>
    </form>

    <div class="d-flex justify-content-between align-items-center mt-3 small">
        <span class="text-muted">Acceso solo para personal autorizado</span>
        <a href="recuperar.php" class="text-decoration-none fw-semibold">Recuperar acceso</a>
    </div>

    <p class="text-center text-muted mt-4 mb-0" style="font-size:.78rem;">
        SIM v1.0 - Solo personal autorizado
    </p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
