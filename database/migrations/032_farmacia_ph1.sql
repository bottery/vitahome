-- ============================================================
-- Migración 032 — PH-1: Farmacia, pedido y entrega (dominio 07 §2)
-- + interruptor del trío de servicios complementarios
-- ============================================================
-- - `farmacias`: catálogo de farmacias aliadas (convenio).
-- - `pedidos_farmacia` + `pedido_farmacia_items`: el paciente
--   convierte su fórmula FIRMADA (C-3) en pedido a domicilio.
--   Un pedido nace SIEMPRE de una prescripción — nunca ítems
--   sueltos. Estados hasta la entrega confirmada.
-- - Config: vigencia de la fórmula para pedir (default 30 días).
-- - DECISIÓN DE NEGOCIO: los tres servicios complementarios
--   (telemedicina, laboratorio, farmacia) quedan APAGADOS por
--   defecto — el lanzamiento inicial es solo médico; el admin los
--   enciende desde Admin → Feature Flags cuando toque.
--
-- Ejecutar:
--   mysql -u root vitahome_db --default-character-set=utf8mb4 < database/migrations/032_farmacia_ph1.sql

-- ================================================================
-- 1. Catálogo de farmacias aliadas
-- ================================================================

CREATE TABLE IF NOT EXISTS `farmacias` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `nombre`     VARCHAR(120) NOT NULL,
    `cobertura`  VARCHAR(200) NULL COMMENT 'Ciudades/zonas de entrega (legible)',
    `contacto`   VARCHAR(150) NULL,
    `convenio`   VARCHAR(200) NULL,
    `activa`     TINYINT(1) NOT NULL DEFAULT 1,
    `creado_en`  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_farmacia_nombre` (`nombre`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `farmacias` (`nombre`, `cobertura`, `contacto`, `convenio`) VALUES
    ('Farmatodo Domicilios', 'Bogotá, Chía, Cajicá', 'domicilios@farmatodo.example', 'CONV-PH-2026-001'),
    ('Droguería Colsubsidio', 'Bogotá y Sabana', 'pedidos@colsubsidio.example', 'CONV-PH-2026-002'),
    ('Farmacia Pasteur', 'Bogotá, Medellín', 'servicio@pasteur.example', 'CONV-PH-2026-003');

-- ================================================================
-- 2. Pedidos de farmacia (nacen SIEMPRE de una prescripción)
-- ================================================================

CREATE TABLE IF NOT EXISTS `pedidos_farmacia` (
    `id`                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `codigo`               VARCHAR(20) NOT NULL DEFAULT 'PENDIENTE',
    `prescripcion_id`      INT UNSIGNED NOT NULL,
    `paciente_id`          INT UNSIGNED NOT NULL,
    `direccion_entrega_id` INT UNSIGNED NOT NULL COMMENT 'Reutiliza direcciones (dominio 02)',
    `farmacia_id`          INT UNSIGNED NOT NULL,
    `estado`               ENUM('pendiente','validada','en_preparacion','en_despacho','entregada','cancelada','rechazada')
                           NOT NULL DEFAULT 'pendiente',
    `costo_medicamentos`   DECIMAL(10,2) NULL COMMENT 'Lo fija la validación de la farmacia',
    `costo_domicilio`      DECIMAL(10,2) NULL,
    `responsable_entrega`  VARCHAR(120) NULL,
    `rechazo_motivo`       VARCHAR(255) NULL,
    `cancelado_motivo`     VARCHAR(255) NULL,
    `despachada_en`        DATETIME NULL,
    `entregada_en`         DATETIME NULL,
    `confirmada_por`       ENUM('paciente','repartidor','auto') NULL COMMENT 'auto = cierre a las 24h sin confirmación, con derecho a reclamo',
    `creado_en`            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `actualizado_en`       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pedido_prescripcion` (`prescripcion_id`, `estado`),
    KEY `idx_pedido_estado` (`estado`),
    CONSTRAINT `fk_ph_prescripcion` FOREIGN KEY (`prescripcion_id`) REFERENCES `prescripciones`(`id`),
    CONSTRAINT `fk_ph_paciente` FOREIGN KEY (`paciente_id`) REFERENCES `pacientes`(`id`),
    CONSTRAINT `fk_ph_direccion` FOREIGN KEY (`direccion_entrega_id`) REFERENCES `direcciones`(`id`),
    CONSTRAINT `fk_ph_farmacia` FOREIGN KEY (`farmacia_id`) REFERENCES `farmacias`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ítems del pedido: referencia a los ítems de la prescripción (04)
CREATE TABLE IF NOT EXISTS `pedido_farmacia_items` (
    `id`                    INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `pedido_id`             INT UNSIGNED NOT NULL,
    `prescripcion_item_id`  INT UNSIGNED NOT NULL,
    `cantidad_dispensada`   VARCHAR(80) NULL COMMENT 'PH-1: informativo; la dispensación parcial formal es PH-2',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_pedido_item` (`pedido_id`, `prescripcion_item_id`),
    CONSTRAINT `fk_phi_pedido` FOREIGN KEY (`pedido_id`) REFERENCES `pedidos_farmacia`(`id`),
    CONSTRAINT `fk_phi_item` FOREIGN KEY (`prescripcion_item_id`) REFERENCES `prescripcion_items`(`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vigencia de la fórmula para poder pedirla (07 §2.3)
INSERT IGNORE INTO `configuracion` (`clave`, `valor`, `descripcion`) VALUES
    ('farmacia_vigencia_formula_dias', '30', 'Días de vigencia de una fórmula para convertirla en pedido de farmacia');

-- ================================================================
-- 3. Permisos PH-1 (07 §2.4)
-- ================================================================

INSERT IGNORE INTO `permisos` (`codigo`, `modulo`, `descripcion`, `critico`) VALUES
    ('pharmacy.order_own',            'farmacia', 'El paciente convierte su fórmula en pedido a domicilio', 0),
    ('pharmacy.track_own',            'farmacia', 'El paciente sigue el estado de sus pedidos', 0),
    ('pharmacy.confirm_delivery_own', 'farmacia', 'El paciente confirma la recepción de su pedido', 0),
    ('pharmacy.view_status',          'farmacia', 'Ver el estado de pedidos (profesional: solo de sus fórmulas)', 0),
    ('pharmacy.manage_orders',        'farmacia', 'Gestionar pedidos: validar, preparar, despachar, entregar', 0),
    ('pharmacy.resolve_incidents',    'farmacia', 'Resolver incidencias: rechazar y cancelar con motivo', 0),
    ('pharmacy.manage_catalog',       'farmacia', 'Administrar el catálogo de farmacias y convenios', 0),
    ('pharmacy.configure',            'farmacia', 'Configurar vigencias y el flag pharmacy.enabled', 1);

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 1, id FROM `permisos` WHERE `codigo` IN ('pharmacy.order_own','pharmacy.track_own','pharmacy.confirm_delivery_own');

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 2, id FROM `permisos` WHERE `codigo` = 'pharmacy.view_status';

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 3, id FROM `permisos` WHERE `codigo` IN ('pharmacy.view_status','pharmacy.manage_orders','pharmacy.resolve_incidents');

INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 4, id FROM `permisos` WHERE `codigo` IN ('pharmacy.manage_catalog','pharmacy.configure');

-- Superadmin (5): catch-all
INSERT IGNORE INTO `rol_permisos` (`rol_id`, `permiso_id`)
SELECT 5, id FROM `permisos`;

-- ================================================================
-- 4. LANZAMIENTO POR ETAPAS: el trío complementario nace APAGADO
--    (el admin lo enciende en Admin → Feature Flags cuando toque)
-- ================================================================

UPDATE `feature_flags` SET `activo` = 0
WHERE `clave` IN ('telemedicine.enabled', 'laboratory.enabled', 'pharmacy.enabled');

INSERT INTO `migraciones` (`archivo`) VALUES ('032_farmacia_ph1.sql');
