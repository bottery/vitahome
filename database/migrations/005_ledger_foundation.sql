-- ============================================================
-- MIGRACIÓN: LEDGER FOUNDATION (BIFM-01)
-- Fecha: 2026-07-02
-- Autorizado por: CTO (PLATFORM READINESS — LEDGER FOUNDATION)
-- Fuentes:
--   BIFM_01_ARCHITECTURE_V2.md
--   BIFM_01_DECISION_RECORD.md (ADR-012)
--   BIFM_BUSINESS_DISCOVERY.md
-- ============================================================
-- Descripción:
--   Tabla inmutable tipo Ledger para liquidaciones financieras.
--   Registra la obligación de pago de VitaHome hacia cada
--   profesional por cada atención médica finalizada.
--
-- Principios:
--   1. Idempotencia: UNIQUE(atencion_id) previene double-spending
--   2. Inmutabilidad: monto_total NO se actualiza post-inserción
--   3. Snapshot financiero: tarifa congelada al momento de la atención
--   4. Forward compatible con pasarelas FinTech
--   5. Máquina de estados blindada (FSM)
-- ============================================================

-- Tabla: liquidaciones (Ledger)
CREATE TABLE `liquidaciones` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,

    -- ============================================================
    -- Relaciones inmutables (snapshot)
    -- ============================================================
    `atencion_id` INT UNSIGNED NOT NULL COMMENT 'Atención que origina la obligación financiera',
    `profesional_id` INT UNSIGNED NOT NULL COMMENT 'Profesional beneficiario de la liquidación',

    -- ============================================================
    -- Snapshot financiero (inmutable post-inserción)
    -- ============================================================
    `monto_total` DECIMAL(12,2) NOT NULL COMMENT 'Tarifa base congelada al momento de la atención (inmutable)',
    `comision_plataforma` DECIMAL(12,2) NOT NULL DEFAULT 0.00 COMMENT 'Monto retenido por VitaHome',
    `monto_profesional` DECIMAL(12,2) NOT NULL COMMENT 'Neto a pagar al profesional (monto_total - comision_plataforma)',
    `porcentaje_comision` DECIMAL(5,2) NOT NULL DEFAULT 0.00 COMMENT 'Porcentaje de comisión aplicado (snapshot)',

    -- ============================================================
    -- Máquina de estados financieros (FSM)
    -- Transiciones válidas:
    --   pendiente → en_proceso | congelada | anulada
    --   en_proceso → pagada | congelada | anulada
    --   congelada → pendiente | anulada
    --   pagada → (terminal)
    --   anulada → (terminal)
    -- ============================================================
    `estado` ENUM('pendiente', 'en_proceso', 'pagada', 'congelada', 'anulada')
        NOT NULL DEFAULT 'pendiente'
        COMMENT 'Estado actual de la liquidación (FSM BIFM)',

    -- ============================================================
    -- Forward compatibility: pasarelas de pago (FinTech)
    -- MVP: estos campos permanecen NULL o se llenan con datos manuales
    -- ============================================================
    `metodo_pago` ENUM('manual', 'transferencia_bancaria', 'pasarela')
        NULL DEFAULT NULL
        COMMENT 'Canal de dispersión de fondos',
    `transaccion_referencia` VARCHAR(100) NULL DEFAULT NULL
        COMMENT 'Referencia externa (banco, pasarela, lote nómina)',
    `gateway_response` TEXT NULL DEFAULT NULL
        COMMENT 'Respuesta cruda de la pasarela de pago (JSON)',

    -- ============================================================
    -- Auditoría y trazabilidad
    -- ============================================================
    `generado_por` INT UNSIGNED NULL DEFAULT NULL
        COMMENT 'Usuario que disparó la generación (sistema o manual)',
    `congelado_por` INT UNSIGNED NULL DEFAULT NULL
        COMMENT 'Coordinador que congeló la liquidación',
    `motivo_congelamiento` VARCHAR(500) NULL DEFAULT NULL
        COMMENT 'Justificación de la congelación (auditoría)',
    `motivo_anulacion` VARCHAR(500) NULL DEFAULT NULL
        COMMENT 'Justificación de la anulación (auditoría)',
    `fecha_estado_cambio` DATETIME NULL DEFAULT NULL
        COMMENT 'Última transición de estado',
    `fecha_pago` DATETIME NULL DEFAULT NULL
        COMMENT 'Fecha de confirmación de dispersión',

    -- ============================================================
    -- Timestamps
    -- ============================================================
    `fecha_creacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        COMMENT 'Fecha de generación de la liquidación',
    `fecha_actualizacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    -- ============================================================
    -- Claves
    -- ============================================================
    PRIMARY KEY (`id`),

    -- Idempotencia: UNA liquidación por atención (ADR-012 §1)
    UNIQUE KEY `uq_liquidacion_atencion` (`atencion_id`),

    -- Índices de consulta
    INDEX `idx_liquidacion_profesional` (`profesional_id`),
    INDEX `idx_liquidacion_estado` (`estado`),
    INDEX `idx_liquidacion_fecha` (`fecha_creacion`),
    INDEX `idx_liquidacion_prof_estado` (`profesional_id`, `estado`),

    -- ============================================================
    -- Foreign Keys
    -- ============================================================
    CONSTRAINT `fk_liquidacion_atencion`
        FOREIGN KEY (`atencion_id`) REFERENCES `atenciones` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT `fk_liquidacion_profesional`
        FOREIGN KEY (`profesional_id`) REFERENCES `profesionales` (`id`)
        ON DELETE RESTRICT ON UPDATE CASCADE,

    CONSTRAINT `fk_liquidacion_generado_por`
        FOREIGN KEY (`generado_por`) REFERENCES `usuarios` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,

    CONSTRAINT `fk_liquidacion_congelado_por`
        FOREIGN KEY (`congelado_por`) REFERENCES `usuarios` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,

    -- ============================================================
    -- CHECK Constraints de integridad financiera
    -- ============================================================

    -- Montos no pueden ser negativos
    CONSTRAINT `chk_liquidacion_monto_total` CHECK (`monto_total` >= 0),
    CONSTRAINT `chk_liquidacion_comision` CHECK (`comision_plataforma` >= 0),
    CONSTRAINT `chk_liquidacion_monto_prof` CHECK (`monto_profesional` >= 0),

    -- Comisión no puede exceder el monto total
    CONSTRAINT `chk_liquidacion_comision_max` CHECK (`comision_plataforma` <= `monto_total`),

    -- Porcentaje de comisión entre 0% y 100%
    CONSTRAINT `chk_liquidacion_pct_comision` CHECK (`porcentaje_comision` BETWEEN 0 AND 100),

    -- Integridad matemática: monto_profesional = monto_total - comision_plataforma
    CONSTRAINT `chk_liquidacion_split` CHECK (`monto_profesional` = `monto_total` - `comision_plataforma`)

) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Ledger inmutable de liquidaciones financieras (BIFM-01)';
