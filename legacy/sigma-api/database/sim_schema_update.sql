-- ============================================================
-- SIM - Sistema Integral de Mantenimiento
-- Script de actualización y creación completa de tablas
-- Base: corporat_sigma_db (MariaDB / MySQL)
-- Versión: 1.0 | Fecha: 2026-04-07
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET FOREIGN_KEY_CHECKS = 0;
START TRANSACTION;
SET time_zone = "+00:00";
SET NAMES utf8mb4;

-- ============================================================
-- 1. ACTUALIZAR TABLAS EXISTENTES
-- ============================================================

-- Actualizar tabla roles (agregar roles faltantes)
INSERT IGNORE INTO `roles` (`id`, `name`, `description`) VALUES
(4, 'Mecanico',    'Técnico de mantenimiento'),
(5, 'Bodeguero',   'Gestión de inventario y bodega'),
(6, 'Compras',     'Gestión de compras y proveedores'),
(7, 'Gerencia',    'Acceso a reportes y dashboards gerenciales');

-- Actualizar tabla assets (campos adicionales)
ALTER TABLE `assets`
  ADD COLUMN IF NOT EXISTS `location_id`               int(11)          DEFAULT NULL  AFTER `criticity`,
  ADD COLUMN IF NOT EXISTS `acquisition_date`          date             DEFAULT NULL  AFTER `location_id`,
  ADD COLUMN IF NOT EXISTS `acquisition_cost`          decimal(15,2)    DEFAULT NULL  AFTER `acquisition_date`,
  ADD COLUMN IF NOT EXISTS `maintenance_interval_hours` decimal(10,2)   DEFAULT NULL  AFTER `acquisition_cost`,
  ADD COLUMN IF NOT EXISTS `maintenance_interval_km`   decimal(10,2)    DEFAULT NULL  AFTER `maintenance_interval_hours`,
  ADD COLUMN IF NOT EXISTS `photo`                     varchar(255)     DEFAULT NULL  AFTER `maintenance_interval_km`,
  ADD COLUMN IF NOT EXISTS `observations`              text             DEFAULT NULL  AFTER `photo`,
  ADD COLUMN IF NOT EXISTS `updated_at`                timestamp        NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `observations`;

-- Actualizar tabla users (campos adicionales)
ALTER TABLE `users`
  ADD COLUMN IF NOT EXISTS `phone`        varchar(20)    DEFAULT NULL  AFTER `email`,
  ADD COLUMN IF NOT EXISTS `position`     varchar(100)   DEFAULT NULL  AFTER `phone`,
  ADD COLUMN IF NOT EXISTS `photo`        varchar(255)   DEFAULT NULL  AFTER `position`,
  ADD COLUMN IF NOT EXISTS `updated_at`   timestamp      NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `created_at`;

-- Actualizar tabla daily_logs (campos adicionales)
ALTER TABLE `daily_logs`
  ADD COLUMN IF NOT EXISTS `shift_supervisor_id`  bigint(20)    DEFAULT NULL  AFTER `operator_id`,
  ADD COLUMN IF NOT EXISTS `start_km`             decimal(12,2) DEFAULT NULL  AFTER `shift`,
  ADD COLUMN IF NOT EXISTS `end_km`               decimal(12,2) DEFAULT NULL  AFTER `start_km`,
  ADD COLUMN IF NOT EXISTS `fuel_type`            enum('DIESEL','GASOLINA','GAS') DEFAULT 'DIESEL' AFTER `fuel_gallons`,
  ADD COLUMN IF NOT EXISTS `observations`         text          DEFAULT NULL  AFTER `incidents`,
  ADD COLUMN IF NOT EXISTS `photos`               text          DEFAULT NULL  AFTER `observations`,
  ADD COLUMN IF NOT EXISTS `synced`               tinyint(1)    DEFAULT 1     AFTER `photos`,
  ADD COLUMN IF NOT EXISTS `updated_at`           timestamp     NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `created_at`;

-- Actualizar tabla spare_parts (campos adicionales)
ALTER TABLE `spare_parts`
  ADD COLUMN IF NOT EXISTS `name`           varchar(255)   DEFAULT NULL  AFTER `part_number`,
  ADD COLUMN IF NOT EXISTS `category`       varchar(100)   DEFAULT NULL  AFTER `name`,
  ADD COLUMN IF NOT EXISTS `supplier_id`    bigint(20)     DEFAULT NULL  AFTER `brand`,
  ADD COLUMN IF NOT EXISTS `max_stock`      decimal(10,2)  DEFAULT 0.00  AFTER `min_stock`,
  ADD COLUMN IF NOT EXISTS `stock_current`  decimal(10,2)  DEFAULT 0.00  AFTER `max_stock`,
  ADD COLUMN IF NOT EXISTS `photo`          varchar(255)   DEFAULT NULL  AFTER `is_critical`,
  ADD COLUMN IF NOT EXISTS `created_at`     timestamp      NULL DEFAULT current_timestamp() AFTER `photo`,
  ADD COLUMN IF NOT EXISTS `updated_at`     timestamp      NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `created_at`;

-- Actualizar tabla tires (campos adicionales)
ALTER TABLE `tires`
  ADD COLUMN IF NOT EXISTS `dot`               varchar(20)    DEFAULT NULL  AFTER `size`,
  ADD COLUMN IF NOT EXISTS `purchase_date`     date           DEFAULT NULL  AFTER `dot`,
  ADD COLUMN IF NOT EXISTS `purchase_cost`     decimal(15,2)  DEFAULT NULL  AFTER `purchase_date`,
  ADD COLUMN IF NOT EXISTS `total_hours`       decimal(12,2)  DEFAULT 0.00  AFTER `purchase_cost`,
  ADD COLUMN IF NOT EXISTS `total_km`          decimal(12,2)  DEFAULT 0.00  AFTER `total_hours`,
  ADD COLUMN IF NOT EXISTS `retreads`          int(11)        DEFAULT 0     AFTER `total_km`,
  ADD COLUMN IF NOT EXISTS `observations`      text           DEFAULT NULL  AFTER `retreads`,
  ADD COLUMN IF NOT EXISTS `created_at`        timestamp      NULL DEFAULT current_timestamp() AFTER `observations`,
  ADD COLUMN IF NOT EXISTS `updated_at`        timestamp      NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `created_at`;

-- ============================================================
-- 2. NUEVAS TABLAS
-- ============================================================

-- ------------------------------------------------------------
-- Tabla: locations (ubicaciones/frentes de trabajo)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `locations` (
  `id`          int(11)       NOT NULL AUTO_INCREMENT,
  `name`        varchar(100)  NOT NULL,
  `code`        varchar(20)   DEFAULT NULL,
  `type`        enum('PLANTA','FRENTE','TALLER','BODEGA','OFICINA') DEFAULT 'FRENTE',
  `description` text          DEFAULT NULL,
  `is_active`   tinyint(1)    DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `locations` (`id`, `name`, `code`, `type`) VALUES
(1, 'Planta Principal',      'PLT-01', 'PLANTA'),
(2, 'Taller de Mantenimiento','TLR-01', 'TALLER'),
(3, 'Bodega Central',        'BDG-01', 'BODEGA');

-- ------------------------------------------------------------
-- Tabla: personal_access_tokens (para autenticación)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `personal_access_tokens` (
  `id`             bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255)        NOT NULL,
  `tokenable_id`   bigint(20) UNSIGNED NOT NULL,
  `name`           varchar(255)        NOT NULL,
  `token`          varchar(64)         NOT NULL,
  `abilities`      text                DEFAULT NULL,
  `last_used_at`   timestamp           NULL DEFAULT NULL,
  `expires_at`     timestamp           NULL DEFAULT NULL,
  `created_at`     timestamp           NULL DEFAULT NULL,
  `updated_at`     timestamp           NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tabla: failure_reports (registro de fallas)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `failure_reports` (
  `id`              bigint(20)    NOT NULL AUTO_INCREMENT,
  `code`            varchar(20)   DEFAULT NULL COMMENT 'Ej: FALL-2026-001',
  `asset_id`        bigint(20)    NOT NULL,
  `reported_by`     bigint(20)    NOT NULL COMMENT 'usuario que reporta',
  `assigned_to`     bigint(20)    DEFAULT NULL COMMENT 'técnico asignado',
  `location_id`     int(11)       DEFAULT NULL,
  `title`           varchar(255)  NOT NULL,
  `description`     text          NOT NULL,
  `failure_type`    enum('MECANICA','ELECTRICA','HIDRAULICA','NEUMATICA','ESTRUCTURAL','OTRO') DEFAULT 'MECANICA',
  `priority`        enum('BAJA','MEDIA','ALTA','CRITICA') DEFAULT 'MEDIA',
  `status`          enum('ABIERTA','EN_PROCESO','RESUELTA','CERRADA','CANCELADA') DEFAULT 'ABIERTA',
  `downtime_hours`  decimal(10,2) DEFAULT NULL,
  `production_impact` enum('NINGUNO','PARCIAL','TOTAL') DEFAULT 'NINGUNO',
  `photos`          text          DEFAULT NULL,
  `detected_at`     datetime      NOT NULL DEFAULT current_timestamp(),
  `resolved_at`     datetime      DEFAULT NULL,
  `root_cause`      text          DEFAULT NULL,
  `corrective_action` text        DEFAULT NULL,
  `synced`          tinyint(1)    DEFAULT 1,
  `created_at`      timestamp     NULL DEFAULT current_timestamp(),
  `updated_at`      timestamp     NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `asset_id` (`asset_id`),
  KEY `reported_by` (`reported_by`),
  KEY `assigned_to` (`assigned_to`),
  KEY `status` (`status`),
  CONSTRAINT `fr_asset_fk` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `fr_reporter_fk` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: work_orders (órdenes de trabajo)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `work_orders` (
  `id`                bigint(20)    NOT NULL AUTO_INCREMENT,
  `code`              varchar(20)   NOT NULL COMMENT 'Ej: OT-2026-0001',
  `asset_id`          bigint(20)    NOT NULL,
  `failure_report_id` bigint(20)    DEFAULT NULL,
  `maintenance_plan_id` bigint(20)  DEFAULT NULL,
  `type`              enum('PREVENTIVO','CORRECTIVO','PREDICTIVO','MEJORA') DEFAULT 'CORRECTIVO',
  `priority`          enum('BAJA','MEDIA','ALTA','CRITICA') DEFAULT 'MEDIA',
  `status`            enum('PENDIENTE','EN_PROCESO','PAUSADA','COMPLETADA','CANCELADA') DEFAULT 'PENDIENTE',
  `title`             varchar(255)  NOT NULL,
  `description`       text          DEFAULT NULL,
  `assigned_to`       bigint(20)    DEFAULT NULL COMMENT 'técnico responsable',
  `created_by`        bigint(20)    NOT NULL,
  `location_id`       int(11)       DEFAULT NULL,
  `scheduled_at`      datetime      DEFAULT NULL,
  `started_at`        datetime      DEFAULT NULL,
  `completed_at`      datetime      DEFAULT NULL,
  `estimated_hours`   decimal(10,2) DEFAULT NULL,
  `actual_hours`      decimal(10,2) DEFAULT NULL,
  `downtime_hours`    decimal(10,2) DEFAULT NULL,
  `labor_cost`        decimal(15,2) DEFAULT 0.00,
  `materials_cost`    decimal(15,2) DEFAULT 0.00,
  `total_cost`        decimal(15,2) DEFAULT 0.00,
  `root_cause`        text          DEFAULT NULL,
  `notes`             text          DEFAULT NULL,
  `created_at`        timestamp     NULL DEFAULT current_timestamp(),
  `updated_at`        timestamp     NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `asset_id` (`asset_id`),
  KEY `assigned_to` (`assigned_to`),
  KEY `status` (`status`),
  CONSTRAINT `wo_asset_fk` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `wo_assigned_fk` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`),
  CONSTRAINT `wo_created_fk` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  CONSTRAINT `wo_failure_fk` FOREIGN KEY (`failure_report_id`) REFERENCES `failure_reports` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: work_order_checklists (checklist por OT)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `work_order_checklists` (
  `id`          bigint(20)    NOT NULL AUTO_INCREMENT,
  `work_order_id` bigint(20)  NOT NULL,
  `task`        varchar(255)  NOT NULL,
  `is_done`     tinyint(1)    DEFAULT 0,
  `done_at`     datetime      DEFAULT NULL,
  `notes`       text          DEFAULT NULL,
  `order`       int(11)       DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `work_order_id` (`work_order_id`),
  CONSTRAINT `woc_wo_fk` FOREIGN KEY (`work_order_id`) REFERENCES `work_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: work_order_materials (repuestos/materiales usados en OT)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `work_order_materials` (
  `id`            bigint(20)    NOT NULL AUTO_INCREMENT,
  `work_order_id` bigint(20)    NOT NULL,
  `spare_part_id` bigint(20)    DEFAULT NULL,
  `description`   varchar(255)  NOT NULL,
  `quantity`      decimal(10,2) NOT NULL DEFAULT 1.00,
  `unit_cost`     decimal(15,2) DEFAULT 0.00,
  `total_cost`    decimal(15,2) DEFAULT 0.00,
  `from_stock`    tinyint(1)    DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `work_order_id` (`work_order_id`),
  KEY `spare_part_id` (`spare_part_id`),
  CONSTRAINT `wom_wo_fk` FOREIGN KEY (`work_order_id`) REFERENCES `work_orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `wom_sp_fk` FOREIGN KEY (`spare_part_id`) REFERENCES `spare_parts` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: maintenance_plans (planes de mantenimiento preventivo)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `maintenance_plans` (
  `id`                  bigint(20)    NOT NULL AUTO_INCREMENT,
  `name`                varchar(255)  NOT NULL,
  `asset_id`            bigint(20)    DEFAULT NULL COMMENT 'NULL = aplica a categoría',
  `category_id`         int(11)       DEFAULT NULL,
  `type`                enum('HORAS','KILOMETRAJE','CALENDARIO','MIXTO') DEFAULT 'HORAS',
  `interval_hours`      decimal(10,2) DEFAULT NULL,
  `interval_km`         decimal(10,2) DEFAULT NULL,
  `interval_days`       int(11)       DEFAULT NULL,
  `description`         text          DEFAULT NULL,
  `estimated_hours`     decimal(10,2) DEFAULT NULL,
  `is_active`           tinyint(1)    DEFAULT 1,
  `last_executed_at`    datetime      DEFAULT NULL,
  `next_due_at`         datetime      DEFAULT NULL,
  `next_due_horometer`  decimal(12,2) DEFAULT NULL,
  `next_due_km`         decimal(12,2) DEFAULT NULL,
  `created_by`          bigint(20)    DEFAULT NULL,
  `created_at`          timestamp     NULL DEFAULT current_timestamp(),
  `updated_at`          timestamp     NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `asset_id` (`asset_id`),
  CONSTRAINT `mp_asset_fk` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: maintenance_plan_tasks (tareas de cada plan)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `maintenance_plan_tasks` (
  `id`              bigint(20)    NOT NULL AUTO_INCREMENT,
  `plan_id`         bigint(20)    NOT NULL,
  `task`            varchar(255)  NOT NULL,
  `description`     text          DEFAULT NULL,
  `estimated_minutes` int(11)     DEFAULT NULL,
  `spare_part_id`   bigint(20)    DEFAULT NULL,
  `spare_part_qty`  decimal(10,2) DEFAULT NULL,
  `order`           int(11)       DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `plan_id` (`plan_id`),
  CONSTRAINT `mpt_plan_fk` FOREIGN KEY (`plan_id`) REFERENCES `maintenance_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: fuel_records (registros de combustible)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `fuel_records` (
  `id`              bigint(20)    NOT NULL AUTO_INCREMENT,
  `asset_id`        bigint(20)    NOT NULL,
  `operator_id`     bigint(20)    DEFAULT NULL,
  `date`            date          NOT NULL,
  `shift`           enum('DIA','NOCHE') DEFAULT 'DIA',
  `fuel_type`       enum('DIESEL','GASOLINA','GAS') DEFAULT 'DIESEL',
  `gallons`         decimal(10,2) NOT NULL DEFAULT 0.00,
  `unit_price`      decimal(10,4) DEFAULT NULL,
  `total_cost`      decimal(15,2) DEFAULT NULL,
  `horometer`       decimal(12,2) DEFAULT NULL COMMENT 'horómetro al cargar',
  `odometer`        decimal(12,2) DEFAULT NULL COMMENT 'km al cargar',
  `expected_gallons` decimal(10,2) DEFAULT NULL COMMENT 'consumo esperado',
  `variance`        decimal(10,2) DEFAULT NULL COMMENT 'diferencia real vs esperado',
  `supplier`        varchar(100)  DEFAULT NULL,
  `invoice_number`  varchar(50)   DEFAULT NULL,
  `notes`           text          DEFAULT NULL,
  `synced`          tinyint(1)    DEFAULT 1,
  `created_at`      timestamp     NULL DEFAULT current_timestamp(),
  `updated_at`      timestamp     NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `asset_id` (`asset_id`),
  KEY `operator_id` (`operator_id`),
  KEY `date` (`date`),
  CONSTRAINT `fr2_asset_fk` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`),
  CONSTRAINT `fr2_operator_fk` FOREIGN KEY (`operator_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: warehouses (bodegas)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `warehouses` (
  `id`          int(11)       NOT NULL AUTO_INCREMENT,
  `name`        varchar(100)  NOT NULL,
  `code`        varchar(20)   DEFAULT NULL,
  `location_id` int(11)       DEFAULT NULL,
  `manager_id`  bigint(20)    DEFAULT NULL,
  `is_active`   tinyint(1)    DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT IGNORE INTO `warehouses` (`id`, `name`, `code`) VALUES
(1, 'Bodega Central', 'BDG-01');

-- ------------------------------------------------------------
-- Tabla: stock (stock actual por repuesto y bodega)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stock` (
  `id`              bigint(20)    NOT NULL AUTO_INCREMENT,
  `spare_part_id`   bigint(20)    NOT NULL,
  `warehouse_id`    int(11)       NOT NULL DEFAULT 1,
  `quantity`        decimal(10,2) NOT NULL DEFAULT 0.00,
  `reserved`        decimal(10,2) DEFAULT 0.00 COMMENT 'reservado para OTs',
  `updated_at`      timestamp     NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `spare_warehouse_unique` (`spare_part_id`, `warehouse_id`),
  KEY `spare_part_id` (`spare_part_id`),
  KEY `warehouse_id` (`warehouse_id`),
  CONSTRAINT `stock_sp_fk` FOREIGN KEY (`spare_part_id`) REFERENCES `spare_parts` (`id`),
  CONSTRAINT `stock_wh_fk` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: stock_movements (movimientos de inventario / kardex)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `stock_movements` (
  `id`              bigint(20)    NOT NULL AUTO_INCREMENT,
  `spare_part_id`   bigint(20)    NOT NULL,
  `warehouse_id`    int(11)       NOT NULL DEFAULT 1,
  `type`            enum('INGRESO','EGRESO','AJUSTE','RESERVA','LIBERACION') NOT NULL,
  `quantity`        decimal(10,2) NOT NULL,
  `unit_cost`       decimal(15,2) DEFAULT NULL,
  `total_cost`      decimal(15,2) DEFAULT NULL,
  `balance`         decimal(10,2) DEFAULT NULL COMMENT 'stock tras el movimiento',
  `reference_type`  varchar(50)   DEFAULT NULL COMMENT 'work_order | purchase_order | manual',
  `reference_id`    bigint(20)    DEFAULT NULL,
  `notes`           text          DEFAULT NULL,
  `user_id`         bigint(20)    DEFAULT NULL,
  `created_at`      timestamp     NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `spare_part_id` (`spare_part_id`),
  KEY `warehouse_id` (`warehouse_id`),
  CONSTRAINT `sm_sp_fk` FOREIGN KEY (`spare_part_id`) REFERENCES `spare_parts` (`id`),
  CONSTRAINT `sm_wh_fk` FOREIGN KEY (`warehouse_id`) REFERENCES `warehouses` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: suppliers (proveedores)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `suppliers` (
  `id`            bigint(20)    NOT NULL AUTO_INCREMENT,
  `name`          varchar(255)  NOT NULL,
  `ruc`           varchar(20)   DEFAULT NULL,
  `contact_name`  varchar(100)  DEFAULT NULL,
  `phone`         varchar(20)   DEFAULT NULL,
  `email`         varchar(100)  DEFAULT NULL,
  `address`       text          DEFAULT NULL,
  `category`      varchar(100)  DEFAULT NULL COMMENT 'repuestos, combustible, servicios...',
  `rating`        tinyint(1)    DEFAULT NULL COMMENT '1-5 estrellas',
  `is_active`     tinyint(1)    DEFAULT 1,
  `notes`         text          DEFAULT NULL,
  `created_at`    timestamp     NULL DEFAULT current_timestamp(),
  `updated_at`    timestamp     NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `ruc` (`ruc`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: purchase_requests (solicitudes de compra)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `purchase_requests` (
  `id`            bigint(20)    NOT NULL AUTO_INCREMENT,
  `code`          varchar(20)   NOT NULL COMMENT 'Ej: SC-2026-001',
  `requested_by`  bigint(20)    NOT NULL,
  `approved_by`   bigint(20)    DEFAULT NULL,
  `work_order_id` bigint(20)    DEFAULT NULL,
  `status`        enum('PENDIENTE','APROBADA','RECHAZADA','EN_COMPRA','RECIBIDA','CANCELADA') DEFAULT 'PENDIENTE',
  `priority`      enum('BAJA','MEDIA','ALTA','URGENTE') DEFAULT 'MEDIA',
  `notes`         text          DEFAULT NULL,
  `approved_at`   datetime      DEFAULT NULL,
  `needed_by`     date          DEFAULT NULL,
  `created_at`    timestamp     NULL DEFAULT current_timestamp(),
  `updated_at`    timestamp     NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `requested_by` (`requested_by`),
  CONSTRAINT `pr_user_fk` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: purchase_request_items (ítems de solicitud)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `purchase_request_items` (
  `id`              bigint(20)    NOT NULL AUTO_INCREMENT,
  `request_id`      bigint(20)    NOT NULL,
  `spare_part_id`   bigint(20)    DEFAULT NULL,
  `description`     varchar(255)  NOT NULL,
  `quantity`        decimal(10,2) NOT NULL,
  `unit_measure`    varchar(20)   DEFAULT 'UNIDAD',
  `estimated_cost`  decimal(15,2) DEFAULT NULL,
  `notes`           text          DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `request_id` (`request_id`),
  CONSTRAINT `pri_req_fk` FOREIGN KEY (`request_id`) REFERENCES `purchase_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: purchase_orders (órdenes de compra)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `purchase_orders` (
  `id`              bigint(20)    NOT NULL AUTO_INCREMENT,
  `code`            varchar(20)   NOT NULL COMMENT 'Ej: OC-2026-001',
  `request_id`      bigint(20)    DEFAULT NULL,
  `supplier_id`     bigint(20)    DEFAULT NULL,
  `created_by`      bigint(20)    NOT NULL,
  `status`          enum('PENDIENTE','ENVIADA','CONFIRMADA','RECIBIDA_PARCIAL','RECIBIDA','CANCELADA') DEFAULT 'PENDIENTE',
  `subtotal`        decimal(15,2) DEFAULT 0.00,
  `tax`             decimal(15,2) DEFAULT 0.00,
  `total`           decimal(15,2) DEFAULT 0.00,
  `currency`        varchar(10)   DEFAULT 'USD',
  `payment_terms`   varchar(100)  DEFAULT NULL,
  `delivery_date`   date          DEFAULT NULL,
  `received_at`     datetime      DEFAULT NULL,
  `notes`           text          DEFAULT NULL,
  `invoice_number`  varchar(50)   DEFAULT NULL,
  `created_at`      timestamp     NULL DEFAULT current_timestamp(),
  `updated_at`      timestamp     NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `supplier_id` (`supplier_id`),
  CONSTRAINT `po_supplier_fk` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: purchase_order_items (ítems de orden de compra)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `purchase_order_items` (
  `id`              bigint(20)    NOT NULL AUTO_INCREMENT,
  `order_id`        bigint(20)    NOT NULL,
  `spare_part_id`   bigint(20)    DEFAULT NULL,
  `description`     varchar(255)  NOT NULL,
  `quantity`        decimal(10,2) NOT NULL,
  `unit_measure`    varchar(20)   DEFAULT 'UNIDAD',
  `unit_price`      decimal(15,4) NOT NULL DEFAULT 0.00,
  `total_price`     decimal(15,2) NOT NULL DEFAULT 0.00,
  `received_qty`    decimal(10,2) DEFAULT 0.00,
  `notes`           text          DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  CONSTRAINT `poi_order_fk` FOREIGN KEY (`order_id`) REFERENCES `purchase_orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: notifications (notificaciones y alertas)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notifications` (
  `id`          bigint(20)    NOT NULL AUTO_INCREMENT,
  `user_id`     bigint(20)    NOT NULL,
  `type`        varchar(50)   NOT NULL COMMENT 'falla_critica, mantenimiento_vencido, stock_bajo...',
  `title`       varchar(255)  NOT NULL,
  `message`     text          NOT NULL,
  `reference_type` varchar(50) DEFAULT NULL,
  `reference_id`   bigint(20) DEFAULT NULL,
  `is_read`     tinyint(1)    DEFAULT 0,
  `read_at`     datetime      DEFAULT NULL,
  `created_at`  timestamp     NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `is_read` (`is_read`),
  CONSTRAINT `notif_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: documents (base de conocimientos)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `documents` (
  `id`          bigint(20)    NOT NULL AUTO_INCREMENT,
  `title`       varchar(255)  NOT NULL,
  `category`    varchar(100)  DEFAULT NULL COMMENT 'manual, procedimiento, guia, certificado...',
  `asset_id`    bigint(20)    DEFAULT NULL,
  `category_asset_id` int(11) DEFAULT NULL,
  `file_path`   varchar(500)  NOT NULL,
  `file_name`   varchar(255)  NOT NULL,
  `file_size`   bigint(20)    DEFAULT NULL,
  `mime_type`   varchar(100)  DEFAULT NULL,
  `description` text          DEFAULT NULL,
  `tags`        varchar(500)  DEFAULT NULL,
  `uploaded_by` bigint(20)    DEFAULT NULL,
  `created_at`  timestamp     NULL DEFAULT current_timestamp(),
  `updated_at`  timestamp     NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `asset_id` (`asset_id`),
  CONSTRAINT `doc_asset_fk` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: kpi_daily (indicadores KPI diarios)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `kpi_daily` (
  `id`                  bigint(20)    NOT NULL AUTO_INCREMENT,
  `date`                date          NOT NULL,
  `asset_id`            bigint(20)    DEFAULT NULL COMMENT 'NULL = global',
  `availability`        decimal(5,2)  DEFAULT NULL COMMENT '% disponibilidad mecánica',
  `mtbf`                decimal(10,2) DEFAULT NULL COMMENT 'Mean Time Between Failures (horas)',
  `mttr`                decimal(10,2) DEFAULT NULL COMMENT 'Mean Time To Repair (horas)',
  `downtime_hours`      decimal(10,2) DEFAULT NULL,
  `productive_hours`    decimal(10,2) DEFAULT NULL,
  `fuel_consumed`       decimal(10,2) DEFAULT NULL,
  `fuel_cost`           decimal(15,2) DEFAULT NULL,
  `maintenance_cost`    decimal(15,2) DEFAULT NULL,
  `work_orders_open`    int(11)       DEFAULT NULL,
  `work_orders_closed`  int(11)       DEFAULT NULL,
  `failures_reported`   int(11)       DEFAULT NULL,
  `created_at`          timestamp     NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `date_asset` (`date`, `asset_id`),
  KEY `date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ------------------------------------------------------------
-- Tabla: spare_part_consumptions (consumo de repuestos por activo)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `spare_part_consumptions` (
  `id`              bigint(20)    NOT NULL AUTO_INCREMENT,
  `spare_part_id`   bigint(20)    NOT NULL,
  `asset_id`        bigint(20)    NOT NULL,
  `work_order_id`   bigint(20)    DEFAULT NULL,
  `quantity`        decimal(10,2) NOT NULL,
  `unit_cost`       decimal(15,2) DEFAULT NULL,
  `total_cost`      decimal(15,2) DEFAULT NULL,
  `horometer_at`    decimal(12,2) DEFAULT NULL,
  `consumed_at`     date          NOT NULL,
  PRIMARY KEY (`id`),
  KEY `spare_part_id` (`spare_part_id`),
  KEY `asset_id` (`asset_id`),
  CONSTRAINT `spc_sp_fk` FOREIGN KEY (`spare_part_id`) REFERENCES `spare_parts` (`id`),
  CONSTRAINT `spc_asset_fk` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- ============================================================
-- RE-ACTIVAR FOREIGN KEYS
-- ============================================================
SET FOREIGN_KEY_CHECKS = 1;
COMMIT;

-- ============================================================
-- FIN DEL SCRIPT
-- ============================================================
-- Tablas creadas/actualizadas:
-- NUEVAS: locations, personal_access_tokens, failure_reports,
--         work_orders, work_order_checklists, work_order_materials,
--         maintenance_plans, maintenance_plan_tasks, fuel_records,
--         warehouses, stock, stock_movements, suppliers,
--         purchase_requests, purchase_request_items,
--         purchase_orders, purchase_order_items,
--         notifications, documents, kpi_daily,
--         spare_part_consumptions
-- ACTUALIZADAS: assets, users, daily_logs, spare_parts, tires, roles
-- ============================================================
