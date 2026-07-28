# Errata 001 — BIFM Business Discovery

**Documento Objetivo:** BIFM_BUSINESS_DISCOVERY.md  
**Nivel de Autoridad:** CTO (Decisión Estratégica Innegociable)  
**Fecha:** 2026-06-29  
**Estado:** Oficial  

El presente documento corrige y complementa al `BIFM_BUSINESS_DISCOVERY.md` original sin alterarlo. Toda la arquitectura de negocio, producto y software deberá regirse estrictamente por las siguientes correcciones.

---

## Corrección 1: Independencia de Dominios (BIFM y CQTP)
Queda estrictamente anulada y sin efecto cualquier mención previa que insinúe que las encuestas del paciente, el Índice de Confianza (ICV) o la plataforma de calidad (CQTP) modifican, penalizan o bonifican financieramente la liquidación de un profesional.

**Declaración Oficial:**
- **CQTP** (Clinical Quality & Trust Platform) mide exclusivamente **Calidad**.
- **BIFM** (Business & Financial Management) administra exclusivamente **Dinero**.
- **Ambos dominios son estrictamente independientes**.

---

## Corrección 2: Definición de Cierres de Servicio
Se deroga la afirmación metodológica *"El cierre clínico depende del cierre financiero"*. En su lugar, el modelo operativo asume la existencia de tres cierres completamente independientes en el tiempo y ejecución:

1. **Cierre Clínico:** Ocurre en el momento exacto en que el profesional guarda la Historia Clínica y finaliza su atención médica.
2. **Cierre Financiero:** Ocurre cuando el motor de BIFM liquida automáticamente el servicio y se efectúa el desembolso o transferencia al profesional.
3. **Cierre Administrativo:** Ocurre cuando Coordinación archiva y finaliza definitivamente el ciclo vital del caso en el sistema (el pago puede depender de este proceso para liberarse al lote).

---

## Nueva Sección: Decisiones Estratégicas del CTO

Para efectos de diseño y reglas de negocio, el CTO establece los siguientes axiomas inmutables para la Capability BIFM:

- **Las encuestas nunca modifican honorarios:** Ningún paciente tiene el poder de retener, descontar o reducir el dinero de un profesional mediante una encuesta de satisfacción.
- **La liquidación es automática:** El cálculo numérico es ciego, estricto y ejecutado automáticamente por el motor tras el Cierre Clínico, exento de subjetividad humana.
- **Dependencia de Pago:** El pago (desembolso) puede depender del Cierre Administrativo dictaminado por la operación.
- **Ajustes Financieros Reservados:** Las compensaciones, adiciones o deducciones monetarias manuales (*VitaCredits* o ajustes) **solo pueden ser realizadas por el Propietario de VitaHome** o el perfil financiero supremo; nunca por pacientes, médicos o coordinadores estándar.
- **Tarifas Parametrizables:** El valor nominal de la atención (tarifas) es parametrizable estáticamente por especialidad médica.
- **Tolerancia a Cancelaciones:** Si un profesional cancela el servicio (Abandono), el mandato sistémico es que el servicio **siempre será reasignado** operativamente a otro profesional disponible para cumplir con el paciente, y se manejarán las retenciones correspondientes según el SLA.
