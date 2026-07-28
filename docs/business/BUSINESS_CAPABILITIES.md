# 🏛️ Arquitectura Empresarial: Business Capabilities

**Estado:** 🟢 AUTORIZADO POR CTO  
**Versión:** 1.0

Este documento rige la arquitectura empresarial de VitaHome. Su propósito es definir la estructura fundacional del negocio, categorizando las habilidades que la organización posee y necesita para alcanzar sus metas estratégicas.

---

## 1. ¿Qué es una Business Capability?

Una **Business Capability** (Capacidad de Negocio) representa una habilidad fundamental y permanente que el negocio posee para generar valor y ejecutar su estrategia.
- Define **QUÉ** hace la organización, no *cómo* lo hace.
- Es completamente agnóstica de la tecnología, de las pantallas, del código o de las personas que la ejecutan temporalmente.
- Mientras que el software, las interfaces y los procesos cambian con el tiempo, la "Capacidad" permanece estable a lo largo de la vida del negocio.

---

## 2. Capability Map (Mapa de Capacidades)

A continuación se presenta la taxonomía oficial de los dominios y sus respectivas capacidades de negocio.

```mermaid
mindmap
  root((VitaHome))
    Atención
      Solicitud
      Atención Domiciliaria
      Atención Virtual
      Hospital en Casa
      Seguimientos
    Operación
      Coordinación
      Asignación
      Agenda
      Cobertura
      SLA
      Despacho
    Calidad
      Encuestas
      ICV
      Auditoría Clínica
      Indicadores
    Profesionales
      Vinculación
      Disponibilidad
      Liquidaciones
      Mérito
      Capacitación
    Pacientes
      Perfil
      Historia Clínica
      Familia
      Seguimiento de Pacientes
    Ecosistema
      Farmacias
      Laboratorios
      Ambulancias
      Veterinarias
      Imágenes Diagnósticas
    Comercial
      Convenios
      Empresas
      IPS
      EPS
      Medicina Prepagada
    Plataforma
      Usuarios
      Seguridad
      Configuración
      AI
      GPS
      Telemedicina Core
      Notificaciones
```

---

## 3. Detalle de Capacidades por Dominio

### 🏥 Dominio: Atención
Representa la prestación directa del servicio clínico al paciente.

| Capacidad | Objetivo | Descripción | Responsable | Procesos Asociados | Módulos Actuales | Módulos Futuros | Madurez | Prioridad |
|---|---|---|---|---|---|---|---|---|
| **Solicitud** | Capturar necesidad | Ingreso formal del requerimiento del paciente. | Paciente/Coord | Triage inicial, radicación | Nueva Solicitud (PWA) | Solicitud IA Automática | Operativa MVP | Alta |
| **Atención Domiciliaria** | Prestar servicio físico | Ejecución de la cita en el hogar. | Profesional | Consulta terreno | Cierre de Atención (PWA) | Ruta Dinámica GPS | Operativa MVP | Crítica |
| **Atención Virtual** | Prestar servicio remoto | Ejecución clínica mediante plataformas asíncronas/sincrónicas. | Profesional | Videoconsulta | Enlace Externo | Streaming Nativo | Operativa Parcial | Alta |
| **Hospital en Casa** | Cuidado crítico | Soporte avanzado e internación domiciliaria. | IPS Aliada | Monitoreo 24/7 | N/A | Panel IoT Médico | No iniciada | Media |
| **Seguimientos** | Continuidad | Verificar estado post-atención médica. | Coordinador | Control telefónico | Historial Clínico | IA Follow-Up | En construcción | Media |

### ⚙️ Dominio: Operación
El motor logístico que hace posible que la demanda y la oferta se encuentren.

| Capacidad | Objetivo | Descripción | Responsable | Procesos Asociados | Módulos Actuales | Módulos Futuros | Madurez | Prioridad |
|---|---|---|---|---|---|---|---|---|
| **Coordinación** | Gobernar flujo | Controlar todas las atenciones activas. | Coordinador | Monitoreo general | Dashboard Admin | Torre de Control V2 | Operativa MVP | Crítica |
| **Asignación** | Emparejar | Cruzar requerimiento con profesional idóneo. | Coordinador | Asignación manual | Asignación PWA | Auto-asignación AI | Operativa MVP | Crítica |
| **Agenda** | Administrar tiempo | Gestión del tiempo de los profesionales. | Profesional | Apertura de slots | Mi Agenda (PWA) | Predicción de demanda | Operativa MVP | Alta |
| **Cobertura** | Delimitar zona | Asegurar servicio geográfico viable. | Coordinador | Validación zonas | Perfil Profesional | Geocercado dinámico | Operativa Parcial | Alta |
| **SLA** | Cumplimiento | Monitorear que los tiempos de respuesta se cumplan. | PMO/Calidad | Auditoría tiempos | Alertas Básicas | Semáforo SLA Predictivo| En construcción | Alta |
| **Despacho** | Movilización | Iniciar el traslado del profesional o recurso. | Coordinador | Transporte | Estado "En Camino" | Integración Transporte | Operativa MVP | Alta |

### 🏆 Dominio: Calidad
Gestión del aseguramiento de la excelencia clínica y del servicio.

| Capacidad | Objetivo | Descripción | Responsable | Procesos Asociados | Módulos Actuales | Módulos Futuros | Madurez | Prioridad |
|---|---|---|---|---|---|---|---|---|
| **Encuestas** | Medir servicio | Obtener feedback directo del paciente post-servicio. | Calidad | Medición NPS | N/A | Modulo Encuestas PWA | No iniciada | Alta |
| **ICV** | Medir valor | Índice de Calidad de Vida e impacto del servicio. | Calidad | Análisis clínico | N/A | Panel Analítico ICV | No iniciada | Media |
| **Auditoría Clínica** | Revisar ética/datos | Validación de que la Historia Clínica es correcta. | Auditor Clínico | Revisión Glosas | Tabla Auditoría Sys | Firma Electrónica | Operativa Parcial | Alta |
| **Indicadores** | Visualizar datos | Métricas macro del ecosistema (T2A, T2C, etc). | Calidad | Reporting | KPIs Dashboard | BI Integrado | Operativa MVP | Alta |

### 👨‍⚕️ Dominio: Profesionales
Gestión del ciclo de vida y bienestar del recurso humano en salud.

| Capacidad | Objetivo | Descripción | Responsable | Procesos Asociados | Módulos Actuales | Módulos Futuros | Madurez | Prioridad |
|---|---|---|---|---|---|---|---|---|
| **Vinculación** | Onboarding | Registro y verificación de credenciales médicas. | Coordinador | Verificación RETHUS | Gestión Usuarios | OCR Documental | Operativa Parcial | Alta |
| **Disponibilidad** | Manejo de Estado | Saber si un profesional puede aceptar casos. | Profesional | Check-in/out | Toggle Estado | AI Fatigue Monitor | Operativa MVP | Crítica |
| **Liquidaciones** | Pagos | Contabilidad del tiempo y servicios prestados. | Finanzas | Cálculo pagos | N/A | Módulo Nómina | No iniciada | Media |
| **Mérito** | Gamificación | Ranking de profesionales basado en métricas. | Calidad | Evaluación | N/A | Ranking Dashboard | No iniciada | Baja |
| **Capacitación** | Formación | Actualización de protocolos médicos. | Coordinador | Educación continua | N/A | LMS Médico | No iniciada | Baja |

### 🧑‍🤝‍🧑 Dominio: Pacientes
Capacidades alrededor de la persona que recibe el cuidado.

| Capacidad | Objetivo | Descripción | Responsable | Procesos Asociados | Módulos Actuales | Módulos Futuros | Madurez | Prioridad |
|---|---|---|---|---|---|---|---|---|
| **Perfil** | Gestión ID | Manejo de datos personales e históricos. | Paciente | Actualización perfil | Mi Perfil (PWA) | Integración RENIEC | Operativa MVP | Alta |
| **Historia Clínica** | Registro vital | Salvaguardar los datos médicos del encuentro. | Profesional | Diagnóstico/Evolución| Detalle Clínico | Integración HL7 | Operativa MVP | Crítica |
| **Familia** | Agrupación | Manejo de beneficiarios bajo una cuenta titular. | Paciente | Gestión Grupo | Beneficiarios | Perfiles Independientes| Operativa MVP | Alta |
| **Seguimiento P.** | Adherencia | Verificar cumplimiento de tratamientos. | Médico | Control post-cita | N/A | IA Recordatorios | No iniciada | Media |

### 🌿 Dominio: Ecosistema
Integración de servicios periféricos esenciales para la salud en casa.

| Capacidad | Objetivo | Descripción | Responsable | Procesos Asociados | Módulos Actuales | Futuros | Madurez | Prioridad |
|---|---|---|---|---|---|---|---|---|
| **Farmacias** | Medicamentos | Suministro de drogas post-consulta. | Operaciones | Despacho fórmulas | N/A | E-commerce Farma | No iniciada | Media |
| **Laboratorios** | Diagnóstico | Toma de muestras en domicilio. | IPS Aliada | Agendamiento Lab | N/A | API Integración LIS | No iniciada | Alta |
| **Ambulancias** | Traslado | Despacho de vehículos de emergencia/básicos. | Coordinador | S.O.S. | N/A | Tracking Ambulancias| No iniciada | Media |
| **Veterinarias** | Salud animal | Atención médica domiciliaria para mascotas. | Vet Aliado | Consulta Veterinaria | N/A | Módulo Mascotas | No iniciada | Baja |
| **Imágenes** | Diagnóstico avanzado| Rx, Ecografías a domicilio. | IPS Aliada | Despacho Equipos | N/A | API Imágenes PACS | No iniciada | Baja |

### 💼 Dominio: Comercial
Modelo de negocio, licenciamiento y alianzas institucionales.

| Capacidad | Objetivo | Descripción | Responsable | Procesos Asociados | Módulos Actuales | Futuros | Madurez | Prioridad |
|---|---|---|---|---|---|---|---|---|
| **Convenios** | Acuerdos | Gestión de contratos y precios con terceros. | Comercial | Negociación | N/A | Módulo Tarifarios | No iniciada | Alta |
| **Empresas** | B2B | Salud ocupacional e in-company. | Comercial | Afiliación Corp | N/A | Panel Corporativo | No iniciada | Media |
| **IPS** | Licenciamiento | Software como Servicio para clínicas. | Comercial | White-labeling | Arquitectura Core | Multitenant System | Escalable | Crítica |
| **EPS** | Afiliados | Integración con el sistema de salud estatal. | Comercial | Facturación RIPS | N/A | Módulo RIPS/Fact | No iniciada | Media |
| **M. Prepagada** | Segmento Premium| Atención diferenciada para pólizas privadas. | Comercial | Gestión Pólizas | N/A | Validación Pólizas | No iniciada | Media |

### 💻 Dominio: Plataforma
Habilidades técnicas y digitales transversales.

| Capacidad | Objetivo | Descripción | Responsable | Procesos Asociados | Módulos Actuales | Futuros | Madurez | Prioridad |
|---|---|---|---|---|---|---|---|---|
| **Usuarios** | Identidad | Autenticación, autorización y roles. | Plataforma | Login, RBAC | AuthController | SSO, Biometría | Operativa MVP | Crítica |
| **Seguridad** | Protección | Defensa contra ataques y privacidad. | Arquitecto | Prevención riesgo | CSRF, Prepared Stmts | Web Application FW| Operativa MVP | Crítica |
| **Configuración** | Parametrización | Ajustes maestros del sistema. | Plataforma | Settings | Constantes, Env | Panel SuperAdmin | Operativa Parcial | Alta |
| **AI** | Inteligencia | Soporte analítico y operativo de la fábrica/sistema. | Plataforma | AI Factory SDLC | Agentes de código | Agentes Clínicos | Escalable | Crítica |
| **GPS** | Localización | Trazabilidad espacial. | Plataforma | Mapas | N/A | API Google Maps | No iniciada | Alta |
| **Telemedicina** | Comunicación | Core de video y audio sincrónico. | Plataforma | WebRTC | Enlaces Externos | WebRTC Nativo | Operativa Parcial | Alta |
| **Notificaciones**| Alertas | Push, Email, SMS transaccionales. | Plataforma | Mensajería | Alertas UI Flash | Push PWA / SMS | Operativa Parcial | Alta |

*Nota Documental:* Todas las capacidades operativas descritas aquí están gobernadas por el `VOS-001_CLINICAL_OPERATIONS.md` y alineadas estratégicamente a la `VISION_2.0.md`.*

---

## 4. Matriz de Madurez Empresarial

Evaluación de en qué punto de su ciclo de vida se encuentra cada Capacidad de Negocio a la fecha actual.

### 🔴 No Iniciada
Hospital en Casa, Encuestas, ICV, Liquidaciones, Mérito, Capacitación, Seguimiento de Pacientes (AI), Farmacias, Laboratorios, Ambulancias, Veterinarias, Imágenes Diagnósticas, Convenios, Empresas, EPS, Medicina Prepagada, GPS.

### 🟠 En Construcción
Seguimientos Operativos, SLA.

### 🟡 Operativa Parcial
Atención Virtual, Cobertura, Auditoría Clínica, Vinculación, Configuración, Telemedicina Core, Notificaciones.

### 🟢 Operativa MVP
Solicitud, Atención Domiciliaria, Coordinación, Asignación, Agenda, Despacho, Indicadores, Disponibilidad, Perfil de Paciente, Historia Clínica, Familia (Beneficiarios), Usuarios, Seguridad.

### 🔵 Escalable / Enterprise Ready
IPS (White-label Architecture Readiness), AI (Fábrica de Software e Integración de Agentes).

---
*Fin del Documento de Arquitectura Empresarial*
