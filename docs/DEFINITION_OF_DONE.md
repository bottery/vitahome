# DEFINITION OF DONE (DoD)

Para que una Capability abandone el estado `IN DEVELOPMENT` y sea clasificada como `CERTIFIED`, debe cumplir inexcusablemente los siguientes criterios de completitud ("Done"):

## Requisitos de Ingeniería
1. **Sin Conflictos de Integración:** El código debe fusionarse limpiamente sin romper tests existentes (No Regressions).
2. **Revisión Paritaria Cumplida:** Posee aprobación explícita (Aprobado) de los Review Masters requeridos.
3. **Control Transaccional:** Todas las escrituras de BD están encapsuladas en `beginTransaction()` y `commit()`, adhiriendo a la Política de Ordenamiento de Candados Globales (`LOCK_ORDER_POLICY`).
4. **Idempotencia:** Si la Capability procesa pagos, eventos (CQTP) o liquidaciones (BIFM), la lógica asegura que un doble clic o re-intento no genere estados duplicados.

## Requisitos de Calidad y Seguridad
5. **Cobertura Pasada:** Ejecución manual o automatizada de los TC (Test Cases) descritos en el requerimiento, sin errores.
6. **Self-Audit Documentado:** Existencia de un archivo `[ID]_SELF_AUDIT.md` redactado por el desarrollador demostrando sus validaciones.
7. **Cero P0/P1 Activos:** No existen vulnerabilidades OWASP ni bloqueantes operativos introducidos.

## Requisitos Operativos
8. **Logging Activo:** Toda acción crítica dentro de la Capability registra un `logAuditoria()` obligatorio trazable al ID del usuario.
9. **Manejo de Errores Limpio:** En caso de falla, la UI muestra un mensaje amigable al usuario (Jamás un Exception Trace de PHP), y efectúa un `rollBack()` seguro en BD.
