# 📖 VitaHome Operating Manual
**La Constitución Oficial de la Organización**

**Versión:** 1.0  
**Estado:** 🟢 AUTORIZADO POR CTO  
**Área:** Gobierno Corporativo  

---

## Capítulo 1: Propósito de VitaHome
VitaHome existe para democratizar, optimizar y asegurar el acceso a servicios de salud de calidad en el domicilio de los pacientes. Nuestro propósito es conectar de manera eficiente y transparente la necesidad médica del paciente con la capacidad y tiempo de los profesionales de la salud, apoyándonos en una plataforma tecnológica sólida que privilegia la confianza, la rapidez y el cuidado humano.

---

## Capítulo 2: Principios Innegociables
1. **La Vida y Salud Primero:** Toda decisión técnica o de negocio se subordina a la seguridad clínica del paciente.
2. **Inmutabilidad de los Datos:** La información clínica (Historia Clínica) y los registros de auditoría jamás se borran de manera destructiva.
3. **Calidad Meritocrática:** El Índice de Confianza (ICV) es sagrado y regula el flujo de oportunidades para los profesionales de la plataforma.
4. **Cero Deuda Técnica Consciente:** No se avanza hacia nuevas funcionalidades si las actuales carecen de estabilidad (Bugfixes y Hotfixes tienen prioridad).
5. **Separación de Capas (Dumb UI / Smart Core):** La lógica de negocio pertenece al Backend; las Vistas solo renderizan información (Arquitectura MVC pura).

---

## Capítulo 3: Gobierno Organizacional
La toma de decisiones recae en un sistema distribuido bajo la metodología AI Factory v2.0.

- **CTO (Chief Technology Officer):** Autoridad suprema. Emite autorizaciones innegociables (Go/No-Go). Ningún código o proceso pasa a producción sin su Gate.
- **PMO Master:** Custodio documental y orquestador operativo. Regula los Sprints, administra el Roadmap y el Backlog de Épicas, asegurando la sincronía organizacional.
- **Arquitecto de Software:** Define el marco técnico (Data Models, MVC, Políticas, APIs). No codifica lógica diaria, traza el mapa.
- **Backend / Frontend:** Responsables de materializar los Implementation Plans y ejecutar código acoplado a las políticas.
- **QA (Funcional y Arquitectura):** Guardianes del software. Ejecutan simulacros de fallas, IDOR, inyecciones y caminos felices.
- **AI Factory:** Entorno donde agentes especializados interactúan basándose exclusivamente en Prompts Maestros definidos por la organización.

---

## Capítulo 4: Proceso Oficial de Desarrollo
El flujo de desarrollo de código en VitaHome es inflexible y secuencial:
1. **Discovery:** Identificación de necesidad de negocio.
2. **Policy / Architecture:** Aprobación del diseño conceptual.
3. **Implementation Plan:** Plan técnico paso a paso.
4. **Aprobación del CTO:** Gate obligatorio.
5. **Ejecución (Desarrollo):** Backend y Frontend operan.
6. **QA (Quality Gates):** Revisiones cruzadas funcionales y de seguridad.
7. **Cierre / Walkthrough:** Documentación final y despliegue local.

---

## Capítulo 5: Proceso Oficial de Producto
Todo nuevo producto o Capability sigue un ciclo iterativo centrado en la experiencia del usuario (Product Slices):
1. Mapeo de la *Business Capability* y el *Patient Journey*.
2. Fraccionamiento en entregas de valor funcionales, medibles y sin dependencias técnicas ciegas.
3. Clasificación en Fases (Fase 1 MVP, Fase 2 Optimización, Fase 3 Escalabilidad).
4. No se codifica ninguna épica que no demuestre entregar un valor directo al Paciente o a la Operación.

---

## Capítulo 6: Proceso Oficial de Operación
Regido estrictamente por el `VOS-001`. El sistema actúa como un ente pasivo y coordinador.
- La decisión clínica pertenece al **Profesional**.
- La autoridad operativa logística es exclusiva del **Coordinador**.
- Los SLAs (Tiempo de Aceptación, Desplazamiento, Atención) son monitoreados por el sistema, el cual levanta alertas para la intervención humana inmediata.

---

## Capítulo 7: Proceso Oficial de Calidad
1. **Calidad de Negocio:** Sostenida por la *Clinical Quality & Trust Platform (CQTP)*. Se basa en encuestas cruzadas y el recálculo constante del ICV.
2. **Calidad de Software:** Respaldada por 10 Quality Gates automatizados y manuales donde se prueba concurrencia (Locking), CSRF y cumplimiento estricto del *Golden Path*.

---

## Capítulo 8: Proceso Oficial de Seguridad
1. Todo acceso a recursos se gestiona mediante un **RoleMiddleware**.
2. Protección nativa a inyecciones SQL a través de `PDO Prepared Statements`.
3. Todo requerimiento crítico muta el sistema dejando una huella sellada en la tabla `auditoria` (Target, Autor, Acción, Timestamp, IP).
4. Control preventivo contra XSS en las salidas renderizadas en Views.

---

## Capítulo 9: Proceso Oficial de Releases
El versionamiento se basa en el documento `VERSIONING_POLICY.md` (SemVer).
1. Un Release solo puede generarse tras la firma de un documento de **Certificación de QA**.
2. Se genera un archivo de versión (Ej. `VERSION_0.5.2_RELEASE.md`).
3. Se actualizan el `CHANGELOG.md` y `PROJECT_STATUS.md`.
4. El despliegue a producción requiere intervención manual del PMO y aprobación del CTO.

---

## Capítulo 10: Proceso Oficial de Escalabilidad
VitaHome priorizará siempre:
1. Paginación Server-Side obligatoria en todo listado (evitando sobrecargas de RAM).
2. Modelado de base de datos relacional y transaccional con índices bien pensados (DBA).
3. Post-MVP: Traslado gradual de cron-jobs asíncronos para tareas automatizadas (penalizaciones de ICV) con el fin de desahogar el *Main Thread* de peticiones.

---

## Capítulo 11: Mapa Oficial de Documentación

| Documento (Nombre) | Nivel | Dependencias | Docs. Relacionados | Responsable | Estado | Fuente de Verdad |
|---|---|---|---|---|---|---|
| **PROJECT_STATUS.md** | 1 - Estratégico | N/A | ROADMAP, CHANGELOG | PMO | Activo | Status Global |
| **ROADMAP_V2.md** | 1 - Estratégico | N/A | EPICS_BACKLOG | PMO | Activo | Futuro Comercial |
| **CHANGELOG.md** | 2 - Táctico | N/A | VERSIONS_RELEASE | PMO | Activo | Historial Cambios |
| **PRODUCT_BIBLE.md** | 1 - Estratégico | N/A | MANIFESTO, VISION | Arquitecto | Activo | Conocimiento Maestro |
| **VOS-001_CLINICAL_OPERATIONS** | 2 - Operativo | MANIFESTO | CQTP_EXECUTION_PLAN | Operaciones / PMO | Activo | Negocio Clínico |
| **VITAHOME_ENGINEERING_HANDBOOK**| 2 - Táctico | VISION_2.0 | QUALITY_GATES, PROMPTS | CTO / Arquitecto | Activo | Reglas de Ingeniería |
| **CQTP_EXECUTION_PLAN.md** | 3 - Ejecución | VOS-001 | CQTP_DEPENDENCY_MATRIX | PMO | Activo | Capability ICV |
| **VITAHOME_PATIENT_1.0_DISCOVERY**| 3 - Producto | VISION_2.0 | PATIENT_EXPERIENCE_ARCH | PMO | Activo | Journey del Paciente |
| ***_IMPLEMENTATION_PLAN.md** | 4 - Técnico | *_DISCOVERY | *_QA_REPORT | Arquitecto | Iterativo | Diseño de Código |

---

## Capítulo 12: Glosario Institucional

- **MCAI (Motor de Coordinación y Asignación Inteligente):** Algoritmo base de asignación de servicios médicos.
- **CQTP (Clinical Quality & Trust Platform):** Plataforma para capturar encuestas y calcular calidad.
- **ICV (Índice de Confianza VitaHome):** Puntaje cualitativo y cuantitativo que define la reputación de los actores en el sistema.
- **BIFM (Business Intelligence & Financial Management):** Capability responsable de validar cobros y emitir liquidaciones de honorarios médicos.
- **Slice (Vertical Slice):** Porción de producto independiente, desplegable y que aporta un valor de negocio medible de punta a punta (frontend a BD).
- **VOS (VitaHome Operating System):** Manual de funcionamiento y procesos humanos de la organización.
- **Dumb UI:** Filosofía de Frontend donde JavaScript no realiza cálculos ni toma decisiones transaccionales, limitándose a renderizar respuestas del servidor.
