# VITAHOME ENGINEERING PLAYBOOK

**Constitución Oficial de la Software Factory de VitaHome**

Este documento es la única fuente de verdad para los procesos, gobernanza y estándares de ingeniería de VitaHome. Todo miembro del equipo técnico, presente o futuro, debe acatar estrictamente estas normativas.

## 1. Filosofía de Ingeniería

1. **Evidencia sobre Suposición:** No se autorizan cambios sin auditoría previa o evidencia de negocio.
2. **Seguridad por Diseño:** El riesgo clínico y la exposición de PHI priman sobre la velocidad de entrega (Time-to-Market).
3. **Gobierno Documental Estricto:** Si no está documentado en un ADR (Decisión) o un NCR (Desviación), no existe. Todo diseño debe aprobarse antes de escribir código.
4. **Independencia de Auditoría:** El creador del código jamás audita su propio código.
5. **Cero Dependencia:** El código es desechable; la arquitectura y los datos son eternos.

## 2. Organización y Roles (Extracto)
- **CTO:** Máxima autoridad técnica. Aprueba Releases y War Rooms.
- **Arquitecto (Principal):** Guardián de los ADRs y el modelo de datos.
- **PMO:** Orquestador del flujo de trabajo, bloquea o prioriza el backlog.
- **Backend/Frontend Review Masters:** Gatekeepers de los PRs.
- **Security / DevOps / DBA / QA:** Monarcas en su dominio. Poseen poder de Veto sobre cualquier despliegue.

## 3. Índice de Políticas Anexas
La gobernanza se divide en los siguientes sub-documentos de obligatorio cumplimiento:
- `ENGINEERING_GOVERNANCE_MODEL.md`
- `SOFTWARE_FACTORY_OPERATING_MODEL.md`
- `DEFINITION_OF_DONE.md`
- `ENGINEERING_STANDARDS.md`
- `CHANGE_MANAGEMENT_POLICY.md`
- `NCR_AND_ADR_POLICY.md`
- `RELEASE_GOVERNANCE.md`
