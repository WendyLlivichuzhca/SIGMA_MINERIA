-- phpMyAdmin SQL Dump
-- Sistema Integral de Mantenimiento (SIM)
-- Base de datos: corporat_sigma_db
-- Nombres de tablas y columnas optimizados y traducidos al ESPAÑOL

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categorias_equipos`
--
CREATE TABLE `categorias_equipos` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `categorias_equipos` (`id`, `nombre`) VALUES
(1, 'Maquinaria Pesada'),
(2, 'Equipo Estacionario'),
(3, 'Transporte Camiones'),
(4, 'Vehículos Utilitarios');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `roles`
--
CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `nombre` varchar(50) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `roles` (`id`, `nombre`, `descripcion`) VALUES
(1, 'Admin', 'Administrador total del sistema'),
(2, 'Supervisor', 'Supervisor de mantenimiento'),
(3, 'Operador', 'Operador de maquinaria'),
(4, 'Mecanico', 'Técnico de mantenimiento'),
(5, 'Bodeguero', 'Gestión de inventario y bodega'),
(6, 'Compras', 'Gestión de compras y proveedores'),
(7, 'Gerencia', 'Acceso a reportes y dashboards gerenciales');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--
CREATE TABLE `usuarios` (
  `id` bigint(20) NOT NULL,
  `nombre_usuario` varchar(100) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `cargo` varchar(100) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `rol_id` int(11) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ubicaciones`
--
CREATE TABLE `ubicaciones` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `codigo` varchar(20) DEFAULT NULL,
  `tipo` enum('PLANTA','FRENTE','TALLER','BODEGA','OFICINA') DEFAULT 'FRENTE',
  `descripcion` text DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `ubicaciones` (`id`, `nombre`, `codigo`, `tipo`) VALUES
(1, 'Planta Principal', 'PLT-01', 'PLANTA'),
(2, 'Taller de Mantenimiento', 'TLR-01', 'TALLER'),
(3, 'Bodega Central', 'BDG-01', 'BODEGA');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `bodegas`
--
CREATE TABLE `bodegas` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `codigo` varchar(20) DEFAULT NULL,
  `ubicacion_id` int(11) DEFAULT NULL,
  `responsable_id` bigint(20) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `bodegas` (`id`, `nombre`, `codigo`, `ubicacion_id`, `responsable_id`, `activo`) VALUES
(1, 'Bodega Central', 'BDG-01', NULL, NULL, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `equipos`
--
CREATE TABLE `equipos` (
  `id` bigint(20) NOT NULL,
  `codigo_interno` varchar(50) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `categoria_id` int(11) DEFAULT NULL,
  `ubicacion_id` int(11) DEFAULT NULL,
  `marca` varchar(100) DEFAULT NULL,
  `modelo` varchar(100) DEFAULT NULL,
  `anio` year(4) DEFAULT NULL,
  `numero_serie` varchar(100) DEFAULT NULL,
  `serie_motor` varchar(100) DEFAULT NULL,
  `estado` enum('OPERATIVO','EN_MANTENIMIENTO','BAJA','STAND_BY') DEFAULT 'OPERATIVO',
  `criticidad` enum('BAJA','MEDIA','ALTA','CRITICA') DEFAULT 'MEDIA',
  `fecha_adquisicion` date DEFAULT NULL,
  `costo_adquisicion` decimal(15,2) DEFAULT NULL,
  `intervalo_mantenimiento_horas` decimal(10,2) DEFAULT NULL,
  `intervalo_mantenimiento_km` decimal(10,2) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `horometro_actual` decimal(12,2) DEFAULT 0.00,
  `odometro_actual` decimal(12,2) DEFAULT 0.00,
  `horometro_ultimo_servicio` decimal(12,2) DEFAULT 0.00,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `proveedores`
--
CREATE TABLE `proveedores` (
  `id` bigint(20) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `ruc` varchar(20) DEFAULT NULL,
  `nombre_contacto` varchar(100) DEFAULT NULL,
  `telefono` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `categoria` varchar(100) DEFAULT NULL,
  `calificacion` tinyint(1) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `notas` text DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `repuestos`
--
CREATE TABLE `repuestos` (
  `id` bigint(20) NOT NULL,
  `numero_parte` varchar(100) NOT NULL,
  `nombre` varchar(255) DEFAULT NULL,
  `categoria` varchar(100) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `marca` varchar(100) DEFAULT NULL,
  `proveedor_id` bigint(20) DEFAULT NULL,
  `unidad_medida` varchar(20) DEFAULT 'UNIDAD',
  `costo_unitario` decimal(15,2) DEFAULT 0.00,
  `stock_minimo` decimal(10,2) DEFAULT 0.00,
  `stock_maximo` decimal(10,2) DEFAULT 0.00,
  `stock_actual` decimal(10,2) DEFAULT 0.00,
  `critico` tinyint(1) DEFAULT 0,
  `foto` varchar(255) DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `inventario`
--
CREATE TABLE `inventario` (
  `id` bigint(20) NOT NULL,
  `repuesto_id` bigint(20) NOT NULL,
  `bodega_id` int(11) NOT NULL DEFAULT 1,
  `cantidad` decimal(10,2) NOT NULL DEFAULT 0.00,
  `reservado` decimal(10,2) DEFAULT 0.00,
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `movimientos_inventario`
--
CREATE TABLE `movimientos_inventario` (
  `id` bigint(20) NOT NULL,
  `repuesto_id` bigint(20) NOT NULL,
  `bodega_id` int(11) NOT NULL DEFAULT 1,
  `tipo` enum('INGRESO','EGRESO','AJUSTE','RESERVA','LIBERACION') NOT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `costo_unitario` decimal(15,2) DEFAULT NULL,
  `costo_total` decimal(15,2) DEFAULT NULL,
  `saldo` decimal(10,2) DEFAULT NULL,
  `tipo_referencia` varchar(50) DEFAULT NULL,
  `referencia_id` bigint(20) DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `usuario_id` bigint(20) DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `neumaticos`
--
CREATE TABLE `neumaticos` (
  `id` bigint(20) NOT NULL,
  `numero_serie` varchar(100) NOT NULL,
  `marca` varchar(100) DEFAULT NULL,
  `modelo` varchar(100) DEFAULT NULL,
  `tamaño` varchar(50) DEFAULT NULL,
  `dot` varchar(20) DEFAULT NULL,
  `fecha_compra` date DEFAULT NULL,
  `costo_compra` decimal(15,2) DEFAULT NULL,
  `horas_totales` decimal(12,2) DEFAULT 0.00,
  `km_totales` decimal(12,2) DEFAULT 0.00,
  `reencauches` int(11) DEFAULT 0,
  `estado` enum('DISPONIBLE','MONTADO','REENCAUCHE','DESECHADO') DEFAULT 'DISPONIBLE',
  `observaciones` text DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `asignaciones_neumaticos`
--
CREATE TABLE `asignaciones_neumaticos` (
  `id` bigint(20) NOT NULL,
  `neumatico_id` bigint(20) DEFAULT NULL,
  `equipo_id` bigint(20) DEFAULT NULL,
  `posicion` varchar(50) DEFAULT NULL,
  `instalado_en` date DEFAULT NULL,
  `horometro_instalacion` decimal(12,2) DEFAULT NULL,
  `removido_en` date DEFAULT NULL,
  `horometro_remocion` decimal(12,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reportes_diarios`
--
-- NOTA: Se quitaron campos de combustible (se usan en registros_combustible)
--
CREATE TABLE `reportes_diarios` (
  `id` bigint(20) NOT NULL,
  `equipo_id` bigint(20) DEFAULT NULL,
  `operador_id` bigint(20) DEFAULT NULL,
  `supervisor_turno_id` bigint(20) DEFAULT NULL,
  `fecha` date NOT NULL,
  `turno` enum('DIA','NOCHE') NOT NULL,
  `km_inicio` decimal(12,2) DEFAULT NULL,
  `km_fin` decimal(12,2) DEFAULT NULL,
  `horometro_inicio` decimal(12,2) DEFAULT NULL,
  `horometro_fin` decimal(12,2) DEFAULT NULL,
  `incidentes` text DEFAULT NULL,
  `observaciones` text DEFAULT NULL,
  `fotos` text DEFAULT NULL,
  `sincronizado` tinyint(1) DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `registros_combustible`
--
CREATE TABLE `registros_combustible` (
  `id` bigint(20) NOT NULL,
  `equipo_id` bigint(20) NOT NULL,
  `operador_id` bigint(20) DEFAULT NULL,
  `fecha` date NOT NULL,
  `turno` enum('DIA','NOCHE') DEFAULT 'DIA',
  `tipo_combustible` enum('DIESEL','GASOLINA','GAS') DEFAULT 'DIESEL',
  `galones` decimal(10,2) NOT NULL DEFAULT 0.00,
  `precio_unitario` decimal(10,4) DEFAULT NULL,
  `costo_total` decimal(15,2) DEFAULT NULL,
  `horometro` decimal(12,2) DEFAULT NULL,
  `odometro` decimal(12,2) DEFAULT NULL,
  `galones_esperados` decimal(10,2) DEFAULT NULL,
  `variacion` decimal(10,2) DEFAULT NULL,
  `proveedor` varchar(100) DEFAULT NULL,
  `numero_factura` varchar(50) DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `sincronizado` tinyint(1) DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `documentos`
--
CREATE TABLE `documentos` (
  `id` bigint(20) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `categoria` varchar(100) DEFAULT NULL,
  `equipo_id` bigint(20) DEFAULT NULL,
  `categoria_equipo_id` int(11) DEFAULT NULL,
  `ruta_archivo` varchar(500) NOT NULL,
  `nombre_archivo` varchar(255) NOT NULL,
  `tamano_archivo` bigint(20) DEFAULT NULL,
  `tipo_mime` varchar(100) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `etiquetas` varchar(500) DEFAULT NULL,
  `subido_por_id` bigint(20) DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reportes_fallas`
--
CREATE TABLE `reportes_fallas` (
  `id` bigint(20) NOT NULL,
  `codigo` varchar(20) DEFAULT NULL,
  `equipo_id` bigint(20) NOT NULL,
  `reportado_por_id` bigint(20) NOT NULL,
  `asignado_a_id` bigint(20) DEFAULT NULL,
  `ubicacion_id` int(11) DEFAULT NULL,
  `titulo` varchar(255) NOT NULL,
  `descripcion` text NOT NULL,
  `tipo_falla` enum('MECANICA','ELECTRICA','HIDRAULICA','NEUMATICA','ESTRUCTURAL','OTRO') DEFAULT 'MECANICA',
  `prioridad` enum('BAJA','MEDIA','ALTA','CRITICA') DEFAULT 'MEDIA',
  `estado` enum('ABIERTA','EN_PROCESO','RESUELTA','CERRADA','CANCELADA') DEFAULT 'ABIERTA',
  `horas_inactividad` decimal(10,2) DEFAULT NULL,
  `impacto_produccion` enum('NINGUNO','PARCIAL','TOTAL') DEFAULT 'NINGUNO',
  `fotos` text DEFAULT NULL,
  `detectado_en` datetime NOT NULL DEFAULT current_timestamp(),
  `resuelto_en` datetime DEFAULT NULL,
  `causa_raiz` text DEFAULT NULL,
  `accion_correctiva` text DEFAULT NULL,
  `sincronizado` tinyint(1) DEFAULT 1,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ordenes_trabajo`
--
CREATE TABLE `ordenes_trabajo` (
  `id` bigint(20) NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `equipo_id` bigint(20) NOT NULL,
  `reporte_falla_id` bigint(20) DEFAULT NULL,
  `plan_mantenimiento_id` bigint(20) DEFAULT NULL,
  `tipo` enum('PREVENTIVO','CORRECTIVO','PREDICTIVO','MEJORA') DEFAULT 'CORRECTIVO',
  `prioridad` enum('BAJA','MEDIA','ALTA','CRITICA') DEFAULT 'MEDIA',
  `estado` enum('PENDIENTE','EN_PROCESO','PAUSADA','COMPLETADA','CANCELADA') DEFAULT 'PENDIENTE',
  `titulo` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `asignado_a_id` bigint(20) DEFAULT NULL,
  `creado_por_id` bigint(20) NOT NULL,
  `ubicacion_id` int(11) DEFAULT NULL,
  `programado_en` datetime DEFAULT NULL,
  `iniciado_en` datetime DEFAULT NULL,
  `completado_en` datetime DEFAULT NULL,
  `horas_estimadas` decimal(10,2) DEFAULT NULL,
  `horas_reales` decimal(10,2) DEFAULT NULL,
  `horas_inactividad` decimal(10,2) DEFAULT NULL,
  `costo_mano_obra` decimal(15,2) DEFAULT 0.00,
  `costo_materiales` decimal(15,2) DEFAULT 0.00,
  `costo_total` decimal(15,2) DEFAULT 0.00,
  `causa_raiz` text DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `checklists_ordenes_trabajo`
--
CREATE TABLE `checklists_ordenes_trabajo` (
  `id` bigint(20) NOT NULL,
  `orden_trabajo_id` bigint(20) NOT NULL,
  `tarea` varchar(255) NOT NULL,
  `completado` tinyint(1) DEFAULT 0,
  `completado_en` datetime DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `orden` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `materiales_ordenes_trabajo`
--
CREATE TABLE `materiales_ordenes_trabajo` (
  `id` bigint(20) NOT NULL,
  `orden_trabajo_id` bigint(20) NOT NULL,
  `repuesto_id` bigint(20) DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` decimal(10,2) NOT NULL DEFAULT 1.00,
  `costo_unitario` decimal(15,2) DEFAULT 0.00,
  `costo_total` decimal(15,2) DEFAULT 0.00,
  `de_inventario` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `planes_mantenimiento`
--
CREATE TABLE `planes_mantenimiento` (
  `id` bigint(20) NOT NULL,
  `nombre` varchar(255) NOT NULL,
  `equipo_id` bigint(20) DEFAULT NULL,
  `categoria_id` int(11) DEFAULT NULL,
  `tipo` enum('HORAS','KILOMETRAJE','CALENDARIO','MIXTO') DEFAULT 'HORAS',
  `intervalo_horas` decimal(10,2) DEFAULT NULL,
  `intervalo_km` decimal(10,2) DEFAULT NULL,
  `intervalo_dias` int(11) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `horas_estimadas` decimal(10,2) DEFAULT NULL,
  `activo` tinyint(1) DEFAULT 1,
  `ultima_ejecucion` datetime DEFAULT NULL,
  `proximo_vencimiento` datetime DEFAULT NULL,
  `proximo_horometro` decimal(12,2) DEFAULT NULL,
  `proximo_km` decimal(12,2) DEFAULT NULL,
  `creado_por_id` bigint(20) DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tareas_plan_mantenimiento`
--
CREATE TABLE `tareas_plan_mantenimiento` (
  `id` bigint(20) NOT NULL,
  `plan_id` bigint(20) NOT NULL,
  `tarea` varchar(255) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `minutos_estimados` int(11) DEFAULT NULL,
  `repuesto_id` bigint(20) DEFAULT NULL,
  `repuesto_cantidad` decimal(10,2) DEFAULT NULL,
  `orden` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `solicitudes_compra`
--
CREATE TABLE `solicitudes_compra` (
  `id` bigint(20) NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `solicitado_por_id` bigint(20) NOT NULL,
  `aprobado_por_id` bigint(20) DEFAULT NULL,
  `orden_trabajo_id` bigint(20) DEFAULT NULL,
  `estado` enum('PENDIENTE','APROBADA','RECHAZADA','EN_COMPRA','RECIBIDA','CANCELADA') DEFAULT 'PENDIENTE',
  `prioridad` enum('BAJA','MEDIA','ALTA','URGENTE') DEFAULT 'MEDIA',
  `notas` text DEFAULT NULL,
  `aprobado_en` datetime DEFAULT NULL,
  `necesario_para` date DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `items_solicitud_compra`
--
CREATE TABLE `items_solicitud_compra` (
  `id` bigint(20) NOT NULL,
  `solicitud_id` bigint(20) NOT NULL,
  `repuesto_id` bigint(20) DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `unidad_medida` varchar(20) DEFAULT 'UNIDAD',
  `costo_estimado` decimal(15,2) DEFAULT NULL,
  `notas` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ordenes_compra`
--
CREATE TABLE `ordenes_compra` (
  `id` bigint(20) NOT NULL,
  `codigo` varchar(20) NOT NULL,
  `solicitud_id` bigint(20) DEFAULT NULL,
  `proveedor_id` bigint(20) DEFAULT NULL,
  `creado_por_id` bigint(20) NOT NULL,
  `estado` enum('PENDIENTE','ENVIADA','CONFIRMADA','RECIBIDA_PARCIAL','RECIBIDA','CANCELADA') DEFAULT 'PENDIENTE',
  `subtotal` decimal(15,2) DEFAULT 0.00,
  `impuestos` decimal(15,2) DEFAULT 0.00,
  `total` decimal(15,2) DEFAULT 0.00,
  `moneda` varchar(10) DEFAULT 'USD',
  `terminos_pago` varchar(100) DEFAULT NULL,
  `fecha_entrega` date DEFAULT NULL,
  `recibido_en` datetime DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `numero_factura` varchar(50) DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT current_timestamp(),
  `actualizado_en` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `items_orden_compra`
--
CREATE TABLE `items_orden_compra` (
  `id` bigint(20) NOT NULL,
  `orden_id` bigint(20) NOT NULL,
  `repuesto_id` bigint(20) DEFAULT NULL,
  `descripcion` varchar(255) NOT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `unidad_medida` varchar(20) DEFAULT 'UNIDAD',
  `precio_unitario` decimal(15,4) NOT NULL DEFAULT 0.0000,
  `precio_total` decimal(15,2) NOT NULL DEFAULT 0.00,
  `cantidad_recibida` decimal(10,2) DEFAULT 0.00,
  `notas` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `kpi_diarios`
--
CREATE TABLE `kpi_diarios` (
  `id` bigint(20) NOT NULL,
  `fecha` date NOT NULL,
  `equipo_id` bigint(20) DEFAULT NULL,
  `disponibilidad` decimal(5,2) DEFAULT NULL,
  `mtbf` decimal(10,2) DEFAULT NULL,
  `mttr` decimal(10,2) DEFAULT NULL,
  `horas_inactividad` decimal(10,2) DEFAULT NULL,
  `horas_productivas` decimal(10,2) DEFAULT NULL,
  `combustible_consumido` decimal(10,2) DEFAULT NULL,
  `costo_combustible` decimal(15,2) DEFAULT NULL,
  `costo_mantenimiento` decimal(15,2) DEFAULT NULL,
  `ordenes_trabajo_abiertas` int(11) DEFAULT NULL,
  `ordenes_trabajo_cerradas` int(11) DEFAULT NULL,
  `fallas_reportadas` int(11) DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notificaciones`
--
CREATE TABLE `notificaciones` (
  `id` bigint(20) NOT NULL,
  `usuario_id` bigint(20) NOT NULL,
  `tipo` varchar(50) NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `mensaje` text NOT NULL,
  `tipo_referencia` varchar(50) DEFAULT NULL,
  `referencia_id` bigint(20) DEFAULT NULL,
  `leido` tinyint(1) DEFAULT 0,
  `leido_en` datetime DEFAULT NULL,
  `creado_en` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `personal_access_tokens`
-- La mantenemos estándar en ingles por compatibilidad con Laravel
--
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tokenable_type` varchar(255) NOT NULL,
  `tokenable_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `token` varchar(64) NOT NULL,
  `abilities` text DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- ÍNDICES Y LLAVES PRIMARIAS
--

-- Llaves primarias
ALTER TABLE `categorias_equipos` ADD PRIMARY KEY (`id`);
ALTER TABLE `roles` ADD PRIMARY KEY (`id`);
ALTER TABLE `usuarios` ADD PRIMARY KEY (`id`);
ALTER TABLE `ubicaciones` ADD PRIMARY KEY (`id`);
ALTER TABLE `bodegas` ADD PRIMARY KEY (`id`);
ALTER TABLE `equipos` ADD PRIMARY KEY (`id`);
ALTER TABLE `proveedores` ADD PRIMARY KEY (`id`);
ALTER TABLE `repuestos` ADD PRIMARY KEY (`id`);
ALTER TABLE `inventario` ADD PRIMARY KEY (`id`);
ALTER TABLE `movimientos_inventario` ADD PRIMARY KEY (`id`);
ALTER TABLE `neumaticos` ADD PRIMARY KEY (`id`);
ALTER TABLE `asignaciones_neumaticos` ADD PRIMARY KEY (`id`);
ALTER TABLE `reportes_diarios` ADD PRIMARY KEY (`id`);
ALTER TABLE `registros_combustible` ADD PRIMARY KEY (`id`);
ALTER TABLE `documentos` ADD PRIMARY KEY (`id`);
ALTER TABLE `reportes_fallas` ADD PRIMARY KEY (`id`);
ALTER TABLE `ordenes_trabajo` ADD PRIMARY KEY (`id`);
ALTER TABLE `checklists_ordenes_trabajo` ADD PRIMARY KEY (`id`);
ALTER TABLE `materiales_ordenes_trabajo` ADD PRIMARY KEY (`id`);
ALTER TABLE `planes_mantenimiento` ADD PRIMARY KEY (`id`);
ALTER TABLE `tareas_plan_mantenimiento` ADD PRIMARY KEY (`id`);
ALTER TABLE `solicitudes_compra` ADD PRIMARY KEY (`id`);
ALTER TABLE `items_solicitud_compra` ADD PRIMARY KEY (`id`);
ALTER TABLE `ordenes_compra` ADD PRIMARY KEY (`id`);
ALTER TABLE `items_orden_compra` ADD PRIMARY KEY (`id`);
ALTER TABLE `kpi_diarios` ADD PRIMARY KEY (`id`);
ALTER TABLE `notificaciones` ADD PRIMARY KEY (`id`);
ALTER TABLE `personal_access_tokens` ADD PRIMARY KEY (`id`);

-- RESTO DE AUTO_INCREMENT (Se agregan los principales)
ALTER TABLE `categorias_equipos` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
ALTER TABLE `roles` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;
ALTER TABLE `usuarios` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `ubicaciones` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;
ALTER TABLE `bodegas` MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
ALTER TABLE `equipos` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `proveedores` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `repuestos` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `inventario` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `movimientos_inventario` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `neumaticos` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `asignaciones_neumaticos` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `reportes_diarios` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `registros_combustible` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `documentos` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `reportes_fallas` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `ordenes_trabajo` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `checklists_ordenes_trabajo` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `materiales_ordenes_trabajo` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `planes_mantenimiento` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `tareas_plan_mantenimiento` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `solicitudes_compra` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `items_solicitud_compra` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `ordenes_compra` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `items_orden_compra` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `kpi_diarios` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `notificaciones` MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;
ALTER TABLE `personal_access_tokens` MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
