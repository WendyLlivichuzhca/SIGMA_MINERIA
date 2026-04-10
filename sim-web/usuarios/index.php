<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../funciones.php';
requireLogin();
requirePermiso('usuarios.gestionar', '../dashboard.php');

$pageTitle = 'Gestion de Usuarios';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificarCsrf();
    $accion = $_POST['accion'] ?? '';

    if ($accion === 'crear' || $accion === 'editar') {
        $id = (int)($_POST['usuario_id'] ?? 0);
        $errors = [];

        $nombreUsuario = trim($_POST['nombre_usuario'] ?? '');
        $nombre = trim($_POST['nombre'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $telefono = trim($_POST['telefono'] ?? '') ?: null;
        $cargo = trim($_POST['cargo'] ?? '') ?: null;
        $rolId = (int)($_POST['rol_id'] ?? 0) ?: null;
        $activo = isset($_POST['activo']) ? 1 : 0;
        $password = $_POST['password'] ?? '';

        if ($nombreUsuario === '') {
            $errors[] = 'El nombre de usuario es obligatorio.';
        }
        if ($nombre === '') {
            $errors[] = 'El nombre completo es obligatorio.';
        }
        if ($email === '') {
            $errors[] = 'El email es obligatorio.';
        }
        if ($accion === 'crear' && $password === '') {
            $errors[] = 'La contrasena es obligatoria para nuevos usuarios.';
        }
        if ($password !== '' && strlen($password) < 6) {
            $errors[] = 'La contrasena debe tener al menos 6 caracteres.';
        }

        if (!$errors) {
            $chk = db()->prepare("SELECT id FROM usuarios WHERE nombre_usuario=? AND id!=?");
            $chk->execute([$nombreUsuario, $id]);
            if ($chk->fetch()) {
                $errors[] = 'El nombre de usuario ya existe.';
            }

            $chkEmail = db()->prepare("SELECT id FROM usuarios WHERE email=? AND id!=?");
            $chkEmail->execute([$email, $id]);
            if ($chkEmail->fetch()) {
                $errors[] = 'El email ya esta registrado.';
            }
        }

        if (!$errors) {
            if ($accion === 'crear') {
                db()->prepare("
                    INSERT INTO usuarios
                        (nombre_usuario, nombre, email, telefono, cargo, rol_id, activo, password, creado_en, actualizado_en)
                    VALUES (?,?,?,?,?,?,?,?,NOW(),NOW())
                ")->execute([
                    $nombreUsuario,
                    $nombre,
                    $email,
                    $telefono,
                    $cargo,
                    $rolId,
                    $activo,
                    password_hash($password, PASSWORD_DEFAULT),
                ]);
                flash('success', "Usuario '{$nombre}' creado correctamente.");
            } else {
                $sql = "UPDATE usuarios SET nombre_usuario=?, nombre=?, email=?, telefono=?, cargo=?, rol_id=?, activo=?, actualizado_en=NOW()";
                $params = [$nombreUsuario, $nombre, $email, $telefono, $cargo, $rolId, $activo];

                if ($password !== '') {
                    $sql .= ", password=?";
                    $params[] = password_hash($password, PASSWORD_DEFAULT);
                }

                $sql .= " WHERE id=?";
                $params[] = $id;
                db()->prepare($sql)->execute($params);
                flash('success', "Usuario '{$nombre}' actualizado.");
            }

            header('Location: index.php');
            exit;
        }

        foreach ($errors as $error) {
            flash('danger', $error);
        }
    }

    if ($accion === 'toggle_activo') {
        $usuarioId = (int)($_POST['usuario_id'] ?? 0);
        $activo = (int)($_POST['activo'] ?? 0);

        if ($usuarioId === (int)$_SESSION['usuario_id']) {
            flash('danger', 'No puedes desactivarte a ti mismo.');
        } else {
            db()->prepare("UPDATE usuarios SET activo=?, actualizado_en=NOW() WHERE id=?")->execute([$activo, $usuarioId]);
            flash('success', $activo ? 'Usuario activado.' : 'Usuario desactivado.');
        }

        header('Location: index.php');
        exit;
    }

    if ($accion === 'reset_password') {
        $usuarioId = (int)($_POST['usuario_id'] ?? 0);

        if ($usuarioId <= 0) {
            flash('danger', 'Usuario no valido para restablecer contrasena.');
            header('Location: index.php');
            exit;
        }

        $usuario = db()->prepare("SELECT id, nombre, nombre_usuario, activo FROM usuarios WHERE id=?");
        $usuario->execute([$usuarioId]);
        $usuario = $usuario->fetch();

        if (!$usuario) {
            flash('danger', 'No se encontro el usuario seleccionado.');
            header('Location: index.php');
            exit;
        }

        $passwordTemporal = trim($_POST['password_temporal'] ?? '');
        if ($passwordTemporal === '') {
            $passwordTemporal = generarPasswordTemporal(10);
        }

        if (strlen($passwordTemporal) < 6) {
            flash('danger', 'La contrasena temporal debe tener al menos 6 caracteres.');
            header('Location: index.php');
            exit;
        }

        db()->prepare("UPDATE usuarios SET password=?, actualizado_en=NOW() WHERE id=?")
            ->execute([password_hash($passwordTemporal, PASSWORD_DEFAULT), $usuarioId]);

        flash('success', "Contrasena restablecida para {$usuario['nombre']} ({$usuario['nombre_usuario']}). Temporal: {$passwordTemporal}");
        header('Location: index.php');
        exit;
    }

    header('Location: index.php');
    exit;
}

$usuarios = db()->query("
    SELECT u.*, r.nombre AS rol
    FROM usuarios u
    LEFT JOIN roles r ON r.id = u.rol_id
    ORDER BY u.activo DESC, u.nombre
")->fetchAll();

$roles = db()->query("SELECT id, nombre, descripcion FROM roles ORDER BY id")->fetchAll();
$permisosRol = matrizPermisosRoles();
$permisosResumen = [
    'dashboard.ver' => 'Dashboard',
    'equipos.editar' => 'Activos y equipos',
    'partes.crear' => 'Partes diarios',
    'fallas.gestionar' => 'Gestion de fallas',
    'ordenes.gestionar' => 'Ordenes de trabajo',
    'planes.editar' => 'Preventivos',
    'inventario.movimientos' => 'Inventario',
    'compras.solicitar' => 'Solicitudes de compra',
    'compras.aprobar' => 'Aprobacion de compras',
    'compras.emitir_oc' => 'Ordenes de compra',
    'compras.recibir' => 'Recepcion de compras',
    'proveedores.gestionar' => 'Proveedores',
    'reportes.ver' => 'Reportes',
    'documentos.subir' => 'Documentos',
    'usuarios.gestionar' => 'Usuarios',
    'configuracion.ver' => 'Configuracion',
];

$extraJs = <<<JS
<script>
function limpiarForm() {
    document.getElementById('inputAccion').value = 'crear';
    document.getElementById('inputUsuarioId').value = '0';
    document.getElementById('modalUsuarioTitulo').textContent = 'Nuevo Usuario';
    document.getElementById('btnGuardarUsuario').textContent = 'Crear Usuario';
    document.getElementById('formUsuario').reset();
    document.getElementById('passObligatorio').style.display = '';
    document.getElementById('passHint').textContent = 'Minimo 6 caracteres';
}

function editarUsuario(u) {
    document.getElementById('inputAccion').value = 'editar';
    document.getElementById('inputUsuarioId').value = u.id;
    document.getElementById('modalUsuarioTitulo').textContent = 'Editar Usuario: ' + u.nombre;
    document.getElementById('btnGuardarUsuario').textContent = 'Guardar Cambios';
    document.getElementById('inputNombreUsuario').value = u.nombre_usuario || '';
    document.getElementById('inputNombre').value = u.nombre || '';
    document.getElementById('inputEmail').value = u.email || '';
    document.getElementById('inputTelefono').value = u.telefono || '';
    document.getElementById('inputCargo').value = u.cargo || '';
    document.getElementById('inputRol').value = u.rol_id || '';
    document.getElementById('inputActivo').checked = Number(u.activo) === 1;
    document.getElementById('inputPassword').value = '';
    document.getElementById('passObligatorio').style.display = 'none';
    document.getElementById('passHint').textContent = 'Dejar vacio para mantener la contrasena actual';
    new bootstrap.Modal(document.getElementById('modalUsuario')).show();
}
</script>
JS;

include __DIR__ . '/../includes/head.php';
include __DIR__ . '/../includes/sidebar.php';
include __DIR__ . '/../includes/topbar.php';
?>

<div class="row g-3">
    <div class="col-md-8">
        <div class="card-sim">
            <div class="card-header bg-white fw-semibold border-bottom d-flex justify-content-between align-items-center px-3 py-2">
                <span><i class="bi bi-people me-2"></i>Usuarios del sistema</span>
                <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalUsuario" onclick="limpiarForm()">
                    <i class="bi bi-person-plus me-1"></i>Nuevo usuario
                </button>
            </div>
            <div class="table-responsive">
                <table class="table mb-0 small align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Usuario</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Cargo</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($usuarios as $u): ?>
                    <?php
                    $rolColor = ['Admin' => 'danger', 'Supervisor' => 'primary', 'Mecanico' => 'success', 'Operador' => 'info', 'Bodeguero' => 'warning', 'Compras' => 'secondary', 'Gerencia' => 'dark'];
                    $badge = $rolColor[$u['rol']] ?? 'secondary';
                    ?>
                    <tr class="<?= !$u['activo'] ? 'table-secondary' : '' ?>">
                        <td class="font-monospace fw-semibold"><?= h($u['nombre_usuario']) ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="user-avatar" style="width: 28px; height: 28px; font-size: .7rem; flex-shrink: 0;">
                                    <?= strtoupper(mb_substr($u['nombre'], 0, 2)) ?>
                                </div>
                                <?= h($u['nombre']) ?>
                            </div>
                        </td>
                        <td><?= h($u['email']) ?></td>
                        <td><?= h($u['cargo'] ?: '--') ?></td>
                        <td><span class="badge bg-<?= $badge ?>"><?= h($u['rol'] ?: '--') ?></span></td>
                        <td>
                            <span class="badge bg-<?= $u['activo'] ? 'success' : 'secondary' ?>">
                                <?= $u['activo'] ? 'Activo' : 'Inactivo' ?>
                            </span>
                        </td>
                        <td>
                            <button class="btn btn-sm btn-outline-primary" title="Editar" onclick='editarUsuario(<?= json_encode($u, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form method="POST" class="d-inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="accion" value="reset_password">
                                <input type="hidden" name="usuario_id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-dark" title="Restablecer contrasena" onclick="return confirm('Se generara una contrasena temporal para este usuario. Continuar?')">
                                    <i class="bi bi-key"></i>
                                </button>
                            </form>
                            <?php if ((int)$u['id'] !== (int)$_SESSION['usuario_id']): ?>
                            <form method="POST" class="d-inline">
                                <?= csrfField() ?>
                                <input type="hidden" name="accion" value="toggle_activo">
                                <input type="hidden" name="usuario_id" value="<?= $u['id'] ?>">
                                <input type="hidden" name="activo" value="<?= $u['activo'] ? 0 : 1 ?>">
                                <button type="submit" class="btn btn-sm btn-outline-<?= $u['activo'] ? 'warning' : 'success' ?>" onclick="return confirm('<?= $u['activo'] ? 'Desactivar' : 'Activar' ?> este usuario?')">
                                    <i class="bi bi-<?= $u['activo'] ? 'person-x' : 'person-check' ?>"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card-sim p-3">
            <h6 class="fw-bold mb-3"><i class="bi bi-shield me-2"></i>Roles del sistema</h6>
            <?php foreach ($roles as $r): ?>
            <div class="d-flex align-items-center gap-2 py-2 border-bottom">
                <span class="badge bg-secondary"><?= h($r['nombre']) ?></span>
                <span class="text-muted small"><?= h($r['descripcion']) ?></span>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="card-sim p-3 mt-3">
            <h6 class="fw-bold mb-2">Estadisticas</h6>
            <div class="d-flex justify-content-between small py-1">
                <span class="text-muted">Total usuarios</span>
                <strong><?= count($usuarios) ?></strong>
            </div>
            <div class="d-flex justify-content-between small py-1">
                <span class="text-muted">Activos</span>
                <strong class="text-success"><?= count(array_filter($usuarios, function ($u) { return (int)$u['activo'] === 1; })) ?></strong>
            </div>
            <div class="d-flex justify-content-between small py-1">
                <span class="text-muted">Inactivos</span>
                <strong class="text-secondary"><?= count(array_filter($usuarios, function ($u) { return (int)$u['activo'] !== 1; })) ?></strong>
            </div>
        </div>

        <div class="card-sim p-3 mt-3">
            <h6 class="fw-bold mb-2"><i class="bi bi-key me-2"></i>Recuperacion de acceso</h6>
            <p class="text-muted small mb-0">
                Desde este modulo ya puedes restablecer una contrasena temporal para cualquier usuario. Luego el usuario podra iniciar sesion y cambiarla desde su siguiente actualizacion.
            </p>
        </div>

        <div class="card-sim p-3 mt-3">
            <h6 class="fw-bold mb-3"><i class="bi bi-shield-lock me-2"></i>Matriz base de permisos</h6>
            <div class="table-responsive">
                <table class="table table-sm small align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Rol</th>
                            <th>Accesos principales</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($roles as $r): ?>
                    <?php $permisosActivos = array_values(array_filter($permisosResumen, function ($permisoKey) use ($permisosRol, $r) {
                        return in_array($permisoKey, $permisosRol[$r['nombre']] ?? [], true);
                    }, ARRAY_FILTER_USE_KEY)); ?>
                    <tr>
                        <td class="fw-semibold"><?= h($r['nombre']) ?></td>
                        <td>
                            <?php if ($permisosActivos): ?>
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach ($permisosActivos as $permisoLabel): ?>
                                <span class="badge bg-light text-dark border"><?= h($permisoLabel) ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php else: ?>
                            <span class="text-muted">Sin accesos definidos</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalUsuario" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold" id="modalUsuarioTitulo">Nuevo Usuario</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="formUsuario">
                <?= csrfField() ?>
                <input type="hidden" name="accion" id="inputAccion" value="crear">
                <input type="hidden" name="usuario_id" id="inputUsuarioId" value="0">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nombre de usuario <span class="text-danger">*</span></label>
                            <input type="text" name="nombre_usuario" id="inputNombreUsuario" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Nombre completo <span class="text-danger">*</span></label>
                            <input type="text" name="nombre" id="inputNombre" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="inputEmail" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Telefono</label>
                            <input type="text" name="telefono" id="inputTelefono" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Cargo</label>
                            <input type="text" name="cargo" id="inputCargo" class="form-control form-control-sm" placeholder="Ej: Mecanico Senior">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Rol</label>
                            <select name="rol_id" id="inputRol" class="form-select form-select-sm">
                                <option value="">-- Sin rol --</option>
                                <?php foreach ($roles as $r): ?>
                                <option value="<?= $r['id'] ?>"><?= h($r['nombre']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="activo" id="inputActivo" value="1" checked>
                                <label class="form-check-label" for="inputActivo">Usuario activo</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Contrasena <span id="passObligatorio" class="text-danger">*</span></label>
                            <input type="password" name="password" id="inputPassword" class="form-control form-control-sm" placeholder="Dejar vacio para no cambiar al editar">
                            <div class="form-text" id="passHint">Minimo 6 caracteres</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="btnGuardarUsuario">Crear Usuario</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
