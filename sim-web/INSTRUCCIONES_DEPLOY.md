# SIM Minería — Instrucciones de Despliegue en cPanel

## 1. Subir archivos al servidor

Sube toda la carpeta `sim-web/` a tu cPanel.
Puedes ponerla en:
- `public_html/sim/` → acceso vía `https://tudominio.com/sim/`
- O dentro de un subdominio: `sim.tudominio.com/`

Usa File Manager del cPanel o FileZilla (FTP).

---

## 2. Editar config.php

Abre el archivo `config.php` y cambia estos valores:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'corporat_sigma_db');
define('DB_USER', 'tu_usuario_cpanel_db');   // ← tu usuario de base de datos
define('DB_PASS', 'tu_contraseña_db');         // ← tu contraseña de base de datos
```

En cPanel el nombre de usuario de DB suele ser: `nombredecuenta_nombredb`

---

## 3. Crear usuario en la base de datos

Ejecuta esto en phpMyAdmin para crear el usuario administrador del sistema:

```sql
INSERT INTO usuarios (nombre, nombre_usuario, email, password, rol_id, activo)
VALUES (
  'Administrador',
  'admin',
  'admin@empresa.com',
  '$2y$12$...', -- Generar con: password_hash('tu_contraseña', PASSWORD_BCRYPT)
  1,   -- rol_id 1 = Admin
  1
);
```

Para generar el hash del password, crea un archivo temporal en tu servidor:
```php
<?php echo password_hash('tu_contraseña_aqui', PASSWORD_BCRYPT); ?>
```
Accede a él desde el navegador, copia el hash, y úsalo en el INSERT.

---

## 4. Verificar permisos de carpetas

```bash
chmod 755 sim-web/
chmod 644 sim-web/*.php
chmod 644 sim-web/**/*.php
```

---

## 5. Probar el sistema

Accede a: `https://tudominio.com/sim/`

Debería redirigirte a la pantalla de login.
Ingresa con el usuario y contraseña que creaste en el paso 3.

---

## 6. Módulos disponibles

| Módulo | URL | Estado |
|--------|-----|--------|
| Login | `/login.php` | ✅ Completo |
| Dashboard | `/dashboard.php` | ✅ Completo |
| Equipos | `/equipos/index.php` | ✅ Completo |
| Fallas | `/fallas/index.php` | ✅ Completo |
| Reportar Falla | `/fallas/nueva.php` | ✅ Completo |
| Kanban OTs | `/ordenes/kanban.php` | ✅ Completo |
| Inventario | `/inventario/index.php` | ✅ Completo |
| Combustible | `/combustible/index.php` | ✅ Completo |
| Reportes KPIs | `/reportes/index.php` | ✅ Completo |

---

## Tecnologías utilizadas
- PHP 8.x + PDO (MariaDB)
- Bootstrap 5.3
- Bootstrap Icons
- Chart.js 4.4
- Sin dependencias adicionales (no requiere Composer)
