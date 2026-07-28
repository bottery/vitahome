# Go Live Blockers Register - Post Review Analysis

**Documento:** GO_LIVE_BLOCKERS_REGISTER.md  
**Fecha:** 2026-07-02  
**Rol Responsable:** Go Live Director  
**Estado de la Operación:** 🔴 NO GO  

---

## 1. 🔴 GO LIVE BLOCKER: Ausencia de Frontends Transaccionales B2C
- **Descripción:** Inexistencia de las Progressive Web Apps (PWA) tanto para el Paciente (Triage Clínico y captura) como para el Profesional (Ejecución Segura de atención).
- **Evidencia:** `PROJECT_STATUS.md` refleja "Fases 3 a 13 - 0% Pendiente", incluyendo la Fase 13 (PWA) y Vistas de Negocio.
- **Riesgo:** El paciente carece de plataforma para solicitar servicios médicos domiciliarios, y el profesional no puede recibirlos ni geolocalizarse.
- **Impacto:** Imposibilidad técnica absoluta de generar y atender demanda. 
- **Acción requerida:** Construir y certificar los flujos PWA para Paciente y Profesional.
- **Responsable:** Frontend PWA & Backend PHP
- **Tiempo estimado:** 8 - 12 Semanas
- **¿Bloquea realmente el Go Live?:** Sí

## 2. 🔴 GO LIVE BLOCKER: Motor de Retención y Pasarelas de Pago No Implementadas
- **Descripción:** El sistema BIFM no cuenta con los controladores necesarios, ni se encuentra integrada la Pasarela de Pago para el "Hold" preventivo de fondos.
- **Evidencia:** `GO_LIVE_MASTER_PLAN.md` estipula el Motor de Retención como capacidad innegociable. `PROJECT_STATUS.md` indica "Fase 7: Pagos - 0%".
- **Riesgo:** Pérdidas financieras crónicas, fraudes, o contracargos bancarios por servicios prestados no cobrados.
- **Impacto:** Ruptura directa de los *Financial Invariants* definidos por la organización.
- **Acción requerida:** Desarrollar integración con Pasarela API y lógica transaccional de pagos (BIFM Ledger).
- **Responsable:** Backend PHP
- **Tiempo estimado:** 4 - 6 Semanas
- **¿Bloquea realmente el Go Live?:** Sí

## 3. 🔴 GO LIVE BLOCKER: Inexistencia del Operations Dispatch Hub
- **Descripción:** La consola administrativa web que le permite a Coordinación auditar los triage, validar comprobantes de pago y asignar médicos manualmente no existe.
- **Evidencia:** `PROJECT_STATUS.md` indica "Fase 12: Panel Admin - 0%". `GO_LIVE_MASTER_PLAN.md` exige un Operations Hub como freno manual (Operations Override).
- **Riesgo:** Ceguera operativa. La Coordinación no podrá intervenir si el MCAI falla o se agotan los tiempos SLA.
- **Impacto:** Colapso de la operación logística ante cualquier eventualidad con un paciente.
- **Acción requerida:** Desarrollar los Dashboards de Coordinación y monitoreo SLA en tiempo real.
- **Responsable:** Backend PHP & Frontend PWA
- **Tiempo estimado:** 4 Semanas
- **¿Bloquea realmente el Go Live?:** Sí

## 4. 🔴 GO LIVE BLOCKER: Cierre Clínico e Inmutabilidad Médica sin Desarrollo
- **Descripción:** El módulo de atención médica, encargado de registrar, sellar y exportar la Historia Clínica (PDF) y Recetas de manera inmutable, no existe.
- **Evidencia:** `PROJECT_STATUS.md` indica "Fase 8: Atención Médica - 0%". `OPERACION_CERO_ACCEPTANCE.md` exige "Certidumbre Médico-Legal" como condición draconiana.
- **Riesgo:** Demandas por mala praxis o alteración ilegal de historias clínicas tras la consulta.
- **Impacto:** Ruptura de los *Clinical Invariants*. Operar de esta manera viola leyes vigentes de salud.
- **Acción requerida:** Implementar el formulario SOAP, el motor generador de PDFs inmutables y la firma electrónica simple.
- **Responsable:** Backend PHP
- **Tiempo estimado:** 3 Semanas
- **¿Bloquea realmente el Go Live?:** Sí

## 5. 🔴 GO LIVE BLOCKER: Dependencias Comerciales y Legales Críticas (On-boarding)
- **Descripción:** A nivel organizacional, el software carece de la flota médica validada y de las protecciones legales.
- **Evidencia:** `GO_LIVE_MASTER_PLAN.md` marca como bloqueadores el On-boarding de Profesionales y el Aval Legal de Contratos (Consentimientos y Habeas Data).
- **Riesgo:** Lanzar una plataforma sin médicos reales habilitados o sin términos de uso legalmente vinculantes en pantalla.
- **Impacto:** Sanciones por la DIAN/Entes Reguladores de Salud y crisis de oferta en el piloto urbano.
- **Acción requerida:** Redactar Textos Legales, integrarlos en el Frontend (Checkboxes vinculantes), y contratar el contingente médico semilla en la ciudad piloto.
- **Responsable:** PMO / Legal / Operaciones
- **Tiempo estimado:** 4 - 8 Semanas
- **¿Bloquea realmente el Go Live?:** Sí

---

## 6. 🟡 OPERATIONAL RISK: Base de Datos Local No Instalada
- **Descripción:** El código SQL de esquema y semillas existe, pero no ha sido instanciado en el entorno local de desarrollo MySQL.
- **Evidencia:** `PROJECT_STATUS.md` (Riesgo R-01 Abierto).
- **Riesgo:** Inviabilidad para efectuar Pruebas End-to-End funcionales de forma acelerada durante el flujo de desarrollo.
- **Impacto:** Retrasos significativos en los ciclos de QA de las próximas entregas.
- **Acción requerida:** Ejecutar `schema.sql` y los scripts semilla en el entorno base local de MySQL.
- **Responsable:** DBA / Backend PHP
- **Tiempo estimado:** 1 Día
- **¿Bloquea realmente el Go Live?:** No (No bloquea el lanzamiento per se, bloquea el ritmo de desarrollo previo).

## 7. 🟡 OPERATIONAL RISK: Vacío de Patrones de Negocio y JavaScript (Interactividad)
- **Descripción:** Hasta la fecha solo hay un controlador base de autenticación y cero módulos de JS (Vanilla JS nulo).
- **Evidencia:** `PROJECT_STATUS.md` (Riesgos R-02 y R-03 Abiertos).
- **Riesgo:** Estancamiento al crear los componentes asíncronos críticos del MVP (Geolocalización, Notificaciones push, validaciones dinámicas).
- **Impacto:** Fricción alta para reanudar el desarrollo rápido de Vistas B2C.
- **Acción requerida:** Desarrollar los módulos JS core (Toast, Modals, API fetchers) y un controlador proxy de negocio transaccional de prueba.
- **Responsable:** Frontend PWA / Backend PHP
- **Tiempo estimado:** 1 - 2 Semanas
- **¿Bloquea realmente el Go Live?:** No (Es deuda técnica inicial que debe pagarse en la construcción, pero no detiene formalmente el *Go Live* por su propia naturaleza).

---

## 8. 🔵 IMPROVEMENT: Directorios de Storage y Testing Automatizado Ausentes
- **Descripción:** No se cuenta con entorno de QA automatizado para pruebas unitarias ni el directorio persistente configurado (storage/) para PDF/Imágenes.
- **Evidencia:** `PROJECT_STATUS.md` (Riesgos R-04 y R-05 diferidos a Fases futuras).
- **Riesgo:** Imposibilidad de resguardar comprobantes de pago de forma provisional en local, y alto porcentaje de QA manual.
- **Impacto:** Posibles micro-regresiones de código no detectadas rápidamente por un pipeline.
- **Acción requerida:** Habilitar estructura de `storage/` con sus respectivos .htaccess y planificar tests automatizados (QA Agent).
- **Responsable:** QA / Backend PHP
- **Tiempo estimado:** 1 Semana
- **¿Bloquea realmente el Go Live?:** No.

---

## Matriz Ejecutiva

| Categoría | Total Hallazgos |
| :--- | :--- |
| **🔴 Total de Go Live Blockers** | **5** |
| **🟡 Total de Operational Risks** | **2** |
| **🔵 Total de Improvements** | **1** |

---

## 🟢 RECOMENDACIÓN FINAL DEL DIRECTOR GO LIVE

**El dictamen permanece en estricto NO GO.**
Se aprueba formalmente el estatus **GO** de salida a Producción Comercial única y exclusivamente cuando la totalidad de los 5 *Go Live Blockers* enumerados en este registro hayan sido construidos, auditados y dados de alta bajo la Certificación de la Operación Cero, sin excepciones de ninguna índole.

**Esperando decisión del CTO.**
