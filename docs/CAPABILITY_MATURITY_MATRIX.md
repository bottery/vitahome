# CAPABILITY MATURITY MATRIX - VitaHome

Matriz de madurez técnica y funcional de las capacidades de negocio.

### Niveles de Madurez:
- **Nivel 0:** Idea (Sin requerimientos)
- **Nivel 1:** Discovery (Requerimientos base)
- **Nivel 2:** Diseño (Arquitectura/UX definida)
- **Nivel 3:** Implementación (En código / Desarrollo)
- **Nivel 4:** Certificada (Pasó QA y Auditoría)
- **Nivel 5:** Producción (Go-Live)

| Código | Capability | Dominio | Nivel Actual | Brecha al Siguiente Nivel |
|--------|------------|---------|--------------|---------------------------|
| C-AUTH-001 | Autenticación | Autenticación | 4 (Certificada) | Desplegar a Prod (Nivel 5) |
| C-PAC-001 | Solicitar Servicio | Paciente | 4 (Certificada) | Desplegar a Prod (Nivel 5) |
| C-PAC-002 | Beneficiarios | Paciente | 2 (Diseño) | Completar backend y vistas |
| C-PAC-003 | Calificaciones | Paciente | 1 (Discovery) | Definir UX y modelo de datos |
| C-PAC-004 | Historial Paciente | Paciente | 4 (Certificada) | Desplegar a Prod (Nivel 5) |
| C-PAC-005 | Perfil Paciente | Paciente | 2 (Diseño) | Implementar controladores |
| C-PRO-001 | Decisión Asignación | Profesional | 4 (Certificada) | Desplegar a Prod (Nivel 5) |
| C-PRO-002 | Agenda | Agenda | 2 (Diseño) | Integrar lógica de conflictos |
| C-PRO-003 | Check-in/out | Profesional | 4 (Certificada) | Desplegar a Prod (Nivel 5) |
| C-COO-001 | Dashboard | Coordinador | 4 (Certificada) | Desplegar a Prod (Nivel 5) |
| C-COO-002 | Asignación MCAI | Operación | 4 (Certificada) | Desplegar a Prod (Nivel 5) |
| C-COO-003 | Pagos Pendientes | Finanzas | 1 (Discovery) | Definir pasarela e integración |
| C-CLI-001 | Borrador HC | Clínica | 4 (Certificada) | Desplegar a Prod (Nivel 5) |
| C-CLI-002 | Cierre Clínico | Clínica | 4 (Certificada) | Desplegar a Prod (Nivel 5) |
| C-FIN-001 | BIFM (Liquidación) | Finanzas | 4 (Certificada) | Desplegar a Prod (Nivel 5) |
| C-CAL-001 | CQTP (Encuesta) | Calidad | 4 (Certificada) | Desplegar a Prod (Nivel 5) |
| C-OPE-001 | ACE (Cierre Admin) | Operación | 4 (Certificada) | Desplegar a Prod (Nivel 5) |
| C-ADM-001 | Usuarios CRUD | Admin | 4 (Certificada) | Desplegar a Prod (Nivel 5) |
| C-ADM-002 | Reportes | Reportes | 1 (Discovery) | Definir KPIs y consultas |
| C-ADM-003 | Configuración | Config | 1 (Discovery) | Diseñar esquema KV |
| C-ADM-004 | Tickets Soporte | Operación | 1 (Discovery) | Levantar flujos de ayuda |
