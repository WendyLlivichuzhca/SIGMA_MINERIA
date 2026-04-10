# SIM – Sistema Integral de Mantenimiento
## Guía de Instalación y Configuración del Backend API

---

## Requisitos del Servidor

- PHP >= 7.4 (recomendado PHP 8.0+)
- Composer >= 2.x
- MariaDB / MySQL >= 10.x
- Base de datos: `corporat_sigma_db`

---

## Pasos de Instalación

### 1. Instalar dependencias PHP
```bash
cd sigma-api
composer install
```

### 2. Instalar Laravel Sanctum (autenticación por tokens)
```bash
composer require laravel/sanctum:^2.11
```

### 3. Configurar el archivo `.env`
Copiar y editar el archivo de entorno:
```bash
cp .env.example .env
```

Editar `.env` con tus datos reales:
```env
APP_NAME="SIM - Mantenimiento"
APP_ENV=production
APP_KEY=         # Se genera en el paso 4
APP_DEBUG=false
APP_URL=https://tudominio.com/api

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=corporat_sigma_db
DB_USERNAME=tu_usuario_db
DB_PASSWORD=tu_password_db

FILESYSTEM_DRIVER=public
```

### 4. Generar clave de aplicación
```bash
php artisan key:generate
```

### 5. Ejecutar el SQL de actualización de base de datos
Importar el archivo de esquema en tu gestor de base de datos (phpMyAdmin o terminal):

```bash
# Opción A: desde terminal
mysql -u usuario -p corporat_sigma_db < database/sim_schema_update.sql

# Opción B: desde phpMyAdmin
# 1. Abrir phpMyAdmin
# 2. Seleccionar base de datos: corporat_sigma_db
# 3. Ir a pestaña "SQL" o "Importar"
# 4. Cargar el archivo: database/sim_schema_update.sql
# 5. Ejecutar
```

### 6. Publicar configuración de Sanctum
```bash
php artisan vendor:publish --provider="Laravel\Sanctum\SanctumServiceProvider"
```

### 7. Agregar Sanctum al middleware de API
Editar `app/Http/Kernel.php` y agregar en `$middlewareGroups['api']`:
```php
'api' => [
    \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
    'throttle:api',
    \Illuminate\Routing\Middleware\SubstituteBindings::class,
],
```

### 8. Crear usuarios iniciales
```bash
php artisan db:seed --class=AdminUserSeeder
```

Esto creará 3 usuarios de prueba:
| Usuario    | Contraseña | Rol        |
|------------|------------|------------|
| admin      | SIM2026*   | Admin      |
| supervisor | SIM2026*   | Supervisor |
| operador1  | SIM2026*   | Operador   |

### 9. Crear enlace de storage para archivos
```bash
php artisan storage:link
```

---

## Estructura de la API

### URL Base
```
https://tudominio.com/api/
```

### Autenticación
Todas las rutas (excepto login) requieren el header:
```
Authorization: Bearer {token}
```

### Endpoints Disponibles

#### Auth
| Método | Ruta              | Descripción              |
|--------|-------------------|--------------------------|
| POST   | /auth/login       | Iniciar sesión           |
| POST   | /auth/logout      | Cerrar sesión            |
| GET    | /auth/me          | Ver perfil actual        |
| PUT    | /auth/me          | Actualizar perfil        |

#### Activos y Equipos
| Método | Ruta                          | Descripción                |
|--------|-------------------------------|----------------------------|
| GET    | /assets                       | Listar activos             |
| POST   | /assets                       | Crear activo               |
| GET    | /assets/{id}                  | Ver activo                 |
| PUT    | /assets/{id}                  | Actualizar activo          |
| PUT    | /assets/{id}/horometer        | Actualizar horómetro       |
| GET    | /assets/categories            | Listar categorías          |

#### Partes Diarios
| Método | Ruta                | Descripción         |
|--------|---------------------|---------------------|
| GET    | /daily-logs         | Listar partes       |
| POST   | /daily-logs         | Crear parte diario  |
| GET    | /daily-logs/{id}    | Ver parte           |
| PUT    | /daily-logs/{id}    | Actualizar          |

#### Fallas
| Método | Ruta              | Descripción           |
|--------|-------------------|-----------------------|
| GET    | /failures         | Listar fallas         |
| POST   | /failures         | Registrar falla       |
| GET    | /failures/{id}    | Ver falla             |
| PUT    | /failures/{id}    | Actualizar falla      |

#### Órdenes de Trabajo
| Método | Ruta                                    | Descripción               |
|--------|-----------------------------------------|---------------------------|
| GET    | /work-orders                            | Listar OTs                |
| POST   | /work-orders                            | Crear OT                  |
| GET    | /work-orders/{id}                       | Ver OT completa           |
| PUT    | /work-orders/{id}                       | Actualizar OT             |
| POST   | /work-orders/{id}/materials             | Agregar material/repuesto |
| POST   | /work-orders/{id}/checklist             | Agregar checklist         |
| PUT    | /work-orders/{id}/checklist/{itemId}    | Marcar tarea              |

#### Planes de Mantenimiento
| Método | Ruta                                      | Descripción               |
|--------|-------------------------------------------|---------------------------|
| GET    | /maintenance-plans                        | Listar planes             |
| POST   | /maintenance-plans                        | Crear plan                |
| GET    | /maintenance-plans/{id}                   | Ver plan                  |
| PUT    | /maintenance-plans/{id}                   | Actualizar plan           |
| POST   | /maintenance-plans/{id}/generate-ot       | Generar OT desde plan     |

#### Combustible
| Método | Ruta              | Descripción           |
|--------|-------------------|-----------------------|
| GET    | /fuel             | Listar registros      |
| POST   | /fuel             | Registrar carga       |
| GET    | /fuel/summary     | Resumen/análisis      |

#### Inventario
| Método | Ruta                              | Descripción           |
|--------|-----------------------------------|-----------------------|
| GET    | /inventory                        | Listar repuestos      |
| POST   | /inventory                        | Crear repuesto        |
| GET    | /inventory/{id}                   | Ver repuesto          |
| GET    | /inventory/low-stock              | Alertas stock bajo    |
| POST   | /inventory/{id}/add-stock         | Ingresar stock        |
| GET    | /inventory/{id}/movements         | Kardex/movimientos    |

#### Compras
| Método | Ruta                                    | Descripción              |
|--------|-----------------------------------------|--------------------------|
| GET    | /purchases/requests                     | Solicitudes de compra    |
| POST   | /purchases/requests                     | Crear solicitud          |
| PUT    | /purchases/requests/{id}/approve        | Aprobar/rechazar         |
| GET    | /purchases/orders                       | Órdenes de compra        |
| POST   | /purchases/orders                       | Crear orden              |
| PUT    | /purchases/orders/{id}/receive          | Recibir mercadería       |
| GET    | /purchases/suppliers                    | Listar proveedores       |
| POST   | /purchases/suppliers                    | Crear proveedor          |

#### Neumáticos
| Método | Ruta                      | Descripción              |
|--------|---------------------------|--------------------------|
| GET    | /tires                    | Listar neumáticos        |
| POST   | /tires                    | Registrar neumático      |
| GET    | /tires/{id}               | Ver neumático            |
| POST   | /tires/{id}/assign        | Montar en equipo         |
| POST   | /tires/{id}/remove        | Retirar de equipo        |

#### Reportes y Dashboard
| Método | Ruta                  | Descripción              |
|--------|-----------------------|--------------------------|
| GET    | /reports/dashboard    | KPIs gerenciales         |
| GET    | /reports/fuel         | Reporte combustible      |
| GET    | /reports/maintenance  | Reporte mantenimiento    |
| GET    | /reports/inventory    | Reporte inventario       |

#### Documentos / Base de Conocimientos
| Método | Ruta              | Descripción          |
|--------|-------------------|----------------------|
| GET    | /documents        | Listar documentos    |
| POST   | /documents        | Subir documento      |
| GET    | /documents/{id}   | Ver documento        |
| DELETE | /documents/{id}   | Eliminar documento   |

#### Notificaciones
| Método | Ruta                          | Descripción              |
|--------|-------------------------------|--------------------------|
| GET    | /notifications                | Ver notificaciones       |
| GET    | /notifications/unread-count   | Cantidad no leídas       |
| PUT    | /notifications/{id}/read      | Marcar como leída        |
| PUT    | /notifications/mark-all-read  | Marcar todas leídas      |

---

## Ejemplo de Login

```bash
curl -X POST https://tudominio.com/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"username": "admin", "password": "SIM2026*"}'
```

**Respuesta:**
```json
{
  "token": "1|abc123...",
  "user": {
    "id": 1,
    "name": "Administrador SIM",
    "username": "admin",
    "email": "admin@sim.local",
    "role": { "id": 1, "name": "Admin" }
  }
}
```

---

## Estructura de Archivos Creados

```
sigma-api/
├── app/
│   ├── Http/Controllers/Api/    ← 14 controladores API
│   └── Models/                  ← 27 modelos Eloquent
├── database/
│   ├── sim_schema_update.sql    ← Script SQL completo
│   └── seeders/
│       └── AdminUserSeeder.php  ← Usuarios iniciales
├── routes/
│   └── api.php                  ← 60+ rutas organizadas
└── INSTALACION.md               ← Este archivo
```

---

## Módulos del Sistema

| #  | Módulo                     | Estado   |
|----|----------------------------|----------|
| 1  | Autenticación (Auth)       | ✅ Listo |
| 2  | Usuarios y Roles           | ✅ Listo |
| 3  | Activos y Equipos          | ✅ Listo |
| 4  | Partes Diarios Operativos  | ✅ Listo |
| 5  | Registro de Fallas         | ✅ Listo |
| 6  | Órdenes de Trabajo (OT)    | ✅ Listo |
| 7  | Planes de Mantenimiento    | ✅ Listo |
| 8  | Control de Combustible     | ✅ Listo |
| 9  | Inventario / Repuestos     | ✅ Listo |
| 10 | Compras y Proveedores      | ✅ Listo |
| 11 | Control de Neumáticos      | ✅ Listo |
| 12 | Notificaciones y Alertas   | ✅ Listo |
| 13 | Base de Conocimientos      | ✅ Listo |
| 14 | Reportes y Dashboard KPI   | ✅ Listo |

---

*Generado por SIM v1.0 | Abril 2026*
