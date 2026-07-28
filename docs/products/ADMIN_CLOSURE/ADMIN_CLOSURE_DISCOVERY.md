# Discovery — Cierre Administrativo (Administrative Closure)

**Documento:** ADMIN_CLOSURE_DISCOVERY.md  
**Rol Responsable:** PMO Master  
**Estado:** 🟢 Oficial (CTO Approved)  

El "Cierre Administrativo" representa la última etapa del ciclo de vida de un servicio en VitaHome. Su propósito es garantizar que ningún expediente médico quede en el limbo operativo, asegurando la trazabilidad absoluta desde la solicitud hasta el archivo definitivo.

---

## 1. ¿Cuándo un expediente puede cerrarse?
Un expediente (caso/solicitud) solo alcanza la condición de "Cerrable" cuando todas las obligaciones contractuales, clínicas, de calidad y financieras hacia el paciente y el profesional han sido extintas o resueltas definitivamente. No es un cierre temporal, es un archivo legal y contable inmutable.

## 2. Dependencias Obligatorias
El Cierre Administrativo es el vértice final del embudo. Depende estrictamente de tres grandes dominios para poder ejecutarse:

- **Historia Clínica (Cierre Clínico):** El expediente no existe médicamente hasta que el profesional firma y guarda la Historia Clínica. Si la HC está abierta o en borrador, el caso está activo.
- **BIFM (Cierre Financiero):** El expediente no se puede archivar si existe una deuda con el médico. BIFM debe certificar que el servicio ya fue liquidado (el motor calculó la deuda) y que el Coordinador/Finanzas ha marcado el pago como emitido/transferido.
- **CQTP (Calidad):** Aunque la encuesta del paciente no altera el dinero del médico (Errata 001), el sistema espera un plazo prudente (ej. 24-48h) para recopilar la encuesta. Si el plazo vence, o si la encuesta se responde, CQTP libera el expediente administrativamente.

## 3. Estados Administrativos
El flujo de cierre transita por los siguientes estados dentro del módulo del Coordinador:
- `Pendiente de Cierre:` El caso ya tuvo cierre clínico y financiero, pero falta la validación humana/sistémica final.
- `Archivado / Cerrado Definitivo:` El estado final de inmutabilidad. Ya no aparece en las bandejas operativas diarias.
- `Retenido Administrativamente:` El cierre se bloquea debido a una disputa legal, financiera o de soporte activo.

## 4. Casos Excepcionales
- **Abandono de Encuesta:** El paciente nunca responde la encuesta de CQTP. El sistema no puede esperar eternamente; tras X horas (SLA parametrizable), el sistema levanta la dependencia y permite el cierre administrativo (Cierre por abandono).
- **Disputa Financiera Abierta:** El médico impugnó el cálculo de BIFM. El caso entra en `Retenido Administrativamente` hasta que el Propietario lo resuelva mediante VitaCredits o ajustes manuales.
- **Evento Adverso Grave (Siniestro):** Si durante la HC el médico reportó un traslado en ambulancia o agresión, el Cierre Administrativo requiere autorización manual estricta del Director Médico, incluso si ya se pagó.
- **Reasignaciones y Cancelaciones:** Si el paciente cancela, el servicio va directo a Cierre Administrativo bajo el subtipo "Cancelado", activando en BIFM la devolución de dinero si aplica.
