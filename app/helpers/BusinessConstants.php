<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * VitaHome MVP 1.0 — Constantes de Negocio
 *
 * Centraliza los "Magic Numbers" del sistema para evitar hardcoding
 * en controladores, servicios y repositorios.
 * Mapea los IDs de roles y de la tabla `tabla_estados`.
 *
 * @package App\Helpers
 * @version 1.0.0
 * @author  Backend PHP VitaHome
 */
final class BusinessConstants
{
    // ================================================================
    // ROLES
    // ================================================================
    public const ROL_PACIENTE    = 1;
    public const ROL_PROFESIONAL = 2;
    public const ROL_COORDINADOR = 3;
    public const ROL_ADMIN       = 4;
    public const ROL_SUPERADMIN  = 5;
    public const ROL_AUDITOR     = 6;
    public const ROL_CONTABILIDAD = 7;

    // ================================================================
    // ESTADOS DE SOLICITUD (tabla_estados)
    // ================================================================
    public const SOLICITUD_PENDIENTE      = 1;
    public const SOLICITUD_ACEPTADA       = 2;
    public const SOLICITUD_RECHAZADA      = 3;
    public const SOLICITUD_PAGO_PENDIENTE = 4;
    public const SOLICITUD_PAGO_VERIFICADO = 5;
    public const SOLICITUD_PAGO_RECHAZADO = 6;
    public const SOLICITUD_EN_CURSO       = 7;
    public const SOLICITUD_COMPLETADA     = 8;
    public const SOLICITUD_CANCELADA      = 9;
    public const SOLICITUD_CERRADA        = 21; // Cierre administrativo (ACE, migración 006)

    // ================================================================
    // REGLAS FINANCIERAS (BIFM)
    // ================================================================

    /** Porcentaje de la tarifa pública que corresponde al profesional. */
    public const PORCENTAJE_HONORARIO_PROFESIONAL = 0.80;

    // ================================================================
    // ESTADOS DE PAGO (tabla_estados)
    // ================================================================
    public const PAGO_PENDIENTE  = 10;
    public const PAGO_VERIFICADO = 11;
    public const PAGO_RECHAZADO  = 12;

    // ================================================================
    // ESTADOS DE ATENCIÓN (tabla_estados)
    // ================================================================
    public const ATENCION_EN_CURSO   = 13;
    public const ATENCION_COMPLETADA = 14;

    // ================================================================
    // ESTADOS DE TICKET (tabla_estados)
    // ================================================================
    public const TICKET_ABIERTO    = 15;
    public const TICKET_EN_PROCESO = 16;
    public const TICKET_RESUELTO   = 17;
    public const TICKET_CERRADO    = 18;

    /**
     * Constructor privado para evitar instanciación de clase estática.
     */
    private function __construct()
    {
    }
}
