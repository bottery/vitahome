# PRODUCT CAPABILITY ROADMAP - VitaHome

Agrupación estratégica de capacidades (Capabilities) para el ciclo de vida del producto.

## Etapa 1: MVP (Go-Live Bloqueado Temporalmente)
*El core transaccional certificado. Suficiente para operar el "Happy Path".*

- `C-AUTH-001` Autenticación Base
- `C-PAC-001` Solicitud de Servicio
- `C-PAC-004` Historial Paciente
- `C-PRO-001` Decisión Asignación (Aceptar/Rechazar)
- `C-PRO-003` Check-in/out (Atención)
- `C-COO-001` Dashboard Operativo
- `C-COO-002` Asignación Manual (MCAI)
- `C-CLI-001` Borrador HC
- `C-CLI-002` Cierre Clínico Oficial
- `C-FIN-001` Liquidación BIFM
- `C-CAL-001` Encuesta CQTP
- `C-OPE-001` Cierre Administrativo ACE
- `C-ADM-001` CRUD Usuarios

*(Nota: Aunque estas capacidades están Nivel 4 Certificadas funcionalmente, el Go-Live depende de la resolución de hallazgos DevOps y Seguridad previamente documentados).*

---

## Etapa 2: Versión 1.1 (Expansión de Autonomía)
*Enfoque en mejorar la experiencia del usuario y reducir carga del coordinador.*

- `C-PAC-002` Gestión de Beneficiarios Familiares
- `C-PAC-003` Interfaz de Calificaciones e Histórico
- `C-PAC-005` Gestión Extendida de Perfil Paciente
- `C-PRO-002` Agenda Autónoma del Profesional (Vacaciones, Bloqueos)
- `C-COO-003` Validación de Pagos y Conciliación
- `C-ADM-004` Gestión de Tickets PQRS (Soporte N1)

---

## Etapa 3: Versión 1.2 (Madurez Corporativa)
*Enfoque en gobierno de datos y flexibilidad administrativa.*

- `C-ADM-002` Centro de Reportes y Analítica (Dashboard Gerencial)
- `C-ADM-003` Panel de Configuración Global Dinámica (SLA, Tarifas)

---

## Etapa 4: Versión 2.0 (Futuro / Post-MVP)
*Enfoque en automatización completa.*

- `C-COO-xxx` Asignación Algorítmica Inteligente (Uber-like) sin intervención del Coordinador.
- `C-CLI-xxx` Historia Clínica Electrónica Completa (CIE-10, Fórmulas, Órdenes).
- `C-FIN-xxx` Integración Pasarelas de Pago Directas (Paciente Paga in-app).
