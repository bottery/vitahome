# GO-LIVE CRITERIA - Operación Cero

Definición explícita de los requisitos innegociables que deben estar en estado `CERTIFIED` (Nivel 4) para autorizar la apertura comercial (Go-Live) de VitaHome.

## Obligatorio para Autorizar Operación Cero (Bloqueantes)
Si alguno de estos puntos falla, el lanzamiento comercial queda **VETADO**:

1. **Hardening de Infraestructura:** Cero variables de entorno (Secrets) hardcodeadas en Git.
2. **Disaster Recovery:** Política de Backups automáticos probada y script de Restore validado.
3. **Seguridad Clínica (Triage `C-CLI-010`):** El sistema debe impedir técnicamente que un paciente agende una urgencia de "Código Rojo" a domicilio.
4. **Resiliencia Legal Clínica (`C-CLI-013`):** Sincronización ininterrumpida de borradores de HC offline para proteger la información del paciente ante pérdida de cobertura.
5. **Seguridad Financiera (`C-COO-003`):** Pasarela de pagos integrada para eliminar fraude manual por WhatsApp.

## Diferible a Versiones Posteriores (No Bloqueantes para el Go-Live)
*Estos ítems pueden esperar a la Release 1.1 o 1.2 porque la empresa operará bajo bajo volumen inicial.*

- Asignación automática "Uber-like" (Los coordinadores humanos pueden soportar hasta ~100-200 servicios diarios manualmente).
- Módulo de Vademécum estructurado (Se acepta texto libre con vigilancia extrema humana temporalmente).
- Agenda médica autónoma (Se acepta manejo por WhatsApp temporalmente para bloqueos).
- Perfiles de Familiares (El paciente principal es el único que puede pedir para sí mismo temporalmente).
- Dispersión Automática (Tesorería puede pagar 50 facturas semanales vía Excel temporalmente).
