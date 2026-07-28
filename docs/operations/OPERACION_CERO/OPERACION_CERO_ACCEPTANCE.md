# Operación Cero — Criterios de Aceptación (Go/No-Go)

**Documento:** OPERACION_CERO_ACCEPTANCE.md  
**Rol Responsable:** PMO Master  
**Estado:** 🟢 Oficial (CTO Approved)  

El objetivo de este documento es establecer de manera draconiana e inequívoca las condiciones que determinan el éxito o el fracaso absoluto de la Operación Cero. Un fallo en cualquiera de estos puntos detiene indefinidamente el lanzamiento del MVP.

---

## CRITERIOS OFICIALES DE APROBACIÓN (GO-LIVE)

La **Operación Cero** será declarada APROBADA y el producto podrá salir a producción real **ÚNICA Y EXCLUSIVAMENTE SI**:

1. **Robustez Transaccional:**
   - No se presenta ningún error HTTP (500 Internal Server Error) en todo el ciclo.
   - No se dispara ninguna excepción (Fatal Error) sin controlar.

2. **Integridad Relacional (Clean Data):**
   - No existen inconsistencias lógicas (Ej. Servicio pagado pero sin precio registrado).
   - No existen registros huérfanos en la base de datos (Ej. Una HC o una liquidación sin el ID de la solicitud principal).

3. **Precisión Financiera (BIFM & Ledger):**
   - No existen dobles liquidaciones (el sistema no debe generar la deuda dos veces ante reintentos o refrescos de pantalla).
   - El Libro Mayor (Ledger) cuadra matemáticamente sin variaciones de un solo centavo.

4. **Certidumbre Médico-Legal:**
   - La Historia Clínica queda certificada, sellada (timestamp) y visible, sin opción a ser borrada por interfaces estándar.

5. **Inmutabilidad Final:**
   - El expediente alcanza exitosamente el estado administrativo máximo ("Archivado" / "Cerrado Definitivo"), cerrando irreversiblemente los Gates operativos, clínicos, de calidad y financieros.

---
**Nota del PMO Master:**
El incumplimiento de siquiera una de estas condiciones constituye un "NO-GO". En dicho escenario, el equipo de ingeniería deberá mitigar la causa raíz (vía Hotfix/Bugfix) y la *Operación Cero* deberá ser repetida íntegramente desde el principio con una nueva solicitud de prueba, hasta que su ejecución sea perfecta.
