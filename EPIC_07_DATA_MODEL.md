# 📊 EPIC_07_DATA_MODEL — Calidad e Índice de Confianza VitaHome

> **Versión**: 1.0
> **Fecha**: 2026-06-23
> **Autor**: DBA VitaHome (Nivel 3)
> **Estado**: 📋 PENDIENTE APROBACIÓN CTO
> **Épica**: 07 — Calidad e ICV
> **Vertical Slices**: 7.1 (Calificación), 7.2 (Motor ICV), 7.3 (Dashboards)

---

## Índice

1. [Documentación Revisada](#1-documentación-revisada)
2. [Análisis del Modelo Existente](#2-análisis-del-modelo-existente)
3. [Decisiones Arquitectónicas](#3-decisiones-arquitectónicas)
4. [Nuevas Entidades](#4-nuevas-entidades)
5. [DER Conceptual](#5-der-conceptual)
6. [DER Lógico](#6-der-lógico)
7. [Detalle de Tablas](#7-detalle-de-tablas)
8. [Relaciones y Cardinalidades](#8-relaciones-y-cardinalidades)
9. [Estrategia del ICV](#9-estrategia-del-icv)
10. [Flujo de Actualización del ICV](#10-flujo-de-actualización-del-icv)
11. [Compatibilidad con Módulos Existentes](#11-compatibilidad-con-módulos-existentes)
12. [Índices y Rendimiento](#12-índices-y-rendimiento)
13. [Migraciones SQL Propuestas](#13-migraciones-sql-propuestas)
14. [Riesgos](#14-riesgos)
15. [Compatibilidad Futura](#15-compatibilidad-futura)

---

## 1. Documentación Revisada

| # | Documento | Estado | Hallazgos clave para EPIC 07 |
|---|---|---|---|
| 1 | QUALITY_AND_ICV_POLICY.md | ✅ Revisado | Definición completa ICV, 5 preguntas bidireccionales, bandas, penalizaciones, bonos, alertas |
| 2 | MCAI.md | ✅ Revisado | ICV como variable primaria de ordenamiento, motor de prioridad, impacto de rechazos |
| 3 | BUSINESS_DOMAIN_MODEL.md | ✅ Revisado | Entidades ICV y Calificación, relación Atención → 2 Calificaciones (bidireccional) |
| 4 | BIFM.md | ✅ Revisado | ICV como métrica reportable, liquidación post-calificación, dashboards |
| 5 | PROFESSIONAL_WORKFLOW.md | ✅ Revisado | Calificación obligatoria, máx. 3 pendientes, flujo Finalizada→Completada |
| 6 | SERVICE_ACCEPTANCE_POLICY.md | ✅ Revisado | Rechazo tácito → impacto ICV, timeout 15 min |
| 7 | CLINICAL_ENCOUNTER_POLICY.md | ✅ Revisado | Timestamps de puntualidad, Paciente Ausente, concurrencia |
| 8 | SYSTEM_OBSERVABILITY.md | ✅ Revisado | KPIs operativos, sistema de alarmas tricolor, métricas ICV |
| 9 | ROADMAP_V2.md | ✅ Revisado | Slices 7.1, 7.2, 7.3 habilitados para inicio |
| 10 | EPICS_BACKLOG.md | ✅ Revisado | EPIC 07 en progreso 0% |
| 11 | EPIC_07_PLANNING.md | ✅ Revisado | Tabla calificaciones ya existe, recálculo síncrono MVP |

> [!NOTE]
> `CLINICAL_RECORD_POLICY.md` no existe en el repositorio. Se procedió sin él — no bloquea este diseño.

---

## 2. Análisis del Modelo Existente

### Tabla `calificaciones` actual

```sql
CREATE TABLE calificaciones (
    id              INT UNSIGNED AUTO_INCREMENT PK,
    solicitud_id    INT UNSIGNED NOT NULL,        -- FK UNIQUE → solicitudes (1:1)
    paciente_id     INT UNSIGNED NOT NULL,        -- FK → pacientes
    profesional_id  INT UNSIGNED NOT NULL,        -- FK → profesionales
    puntuacion      TINYINT UNSIGNED NOT NULL,    -- CHECK 1-5
    comentario      TEXT NULL,
    fecha_creacion  DATETIME DEFAULT CURRENT_TIMESTAMP
);
```

### Brechas detectadas

| # | Brecha | Requisito de negocio | Estado |
|---|---|---|---|
| 1 | **Unidireccional** — solo paciente→profesional | QUALITY_AND_ICV_POLICY §5-§6 exige **bidireccional** (2 encuestas por atención) | ❌ No soportado |
| 2 | **1 puntuación global** — sin dimensiones | QUALITY_AND_ICV_POLICY §5 define **5 preguntas** por encuesta | ❌ No soportado |
| 3 | **Sin ICV como entidad independiente** | CTO: "No reutilizar calificacion_promedio como ICV" | ❌ No soportado |
| 4 | **Sin historial ICV** | QUALITY_AND_ICV_POLICY §3: trazabilidad obligatoria | ❌ No soportado |
| 5 | **Sin alertas de calidad** | QUALITY_AND_ICV_POLICY §18: alertas roja/naranja/amarilla | ❌ No soportado |
| 6 | **Sin detección de represalias** | QUALITY_AND_ICV_POLICY §16: congelamiento de ratings mutuos | ❌ No soportado |

### Campo `calificacion_promedio` en `profesionales`

```sql
calificacion_promedio  DECIMAL(3,2) NOT NULL DEFAULT 0.00
```

> [!IMPORTANT]
> **Restricción CTO**: Este campo representa la media aritmética simple de puntuaciones (stars). **NO** es el ICV. El ICV es una métrica ponderada multidimensional (0-100). Ambos coexistirán.

---

## 3. Decisiones Arquitectónicas

### DA-01: Nuevo subsistema de encuestas multidimensional

**Problema**: La tabla `calificaciones` actual soporta solo 1 puntuación global unidireccional. El negocio requiere 5 dimensiones bidireccionales.

**Decisión**: Crear un subsistema de 3 tablas normalizadas (`encuestas`, `preguntas_encuesta`, `respuestas_encuesta`) que extiende el concepto de calificaciones para EPIC 07+.

**Justificación**: La tabla `calificaciones` existente NO se elimina — permanece como módulo certificado. Las nuevas tablas representan un dominio expandido. Backend determinará cuándo deprecar la tabla original.

---

### DA-02: ICV como entidad independiente con historial

**Problema**: El ICV es una métrica compleja (0-100, ponderada, con bonos y penalizaciones) que debe tener trazabilidad de cada punto ganado/perdido.

**Decisión**: Crear `indice_confianza` (snapshot actual) + `icv_historial` (log de cada cambio) como tablas separadas de `profesionales`.

**Justificación**:
- Cumple restricción CTO de no reutilizar `calificacion_promedio`
- Normalización 3FN: el ICV tiene atributos propios (banda, fecha cálculo, total eventos)
- El historial permite auditoría, gráficos de evolución, y ML futuro
- No modifica la tabla `profesionales` certificada

---

### DA-03: Alertas de calidad como entidad materializada

**Problema**: El sistema debe generar alertas tricolor (roja/naranja/amarilla) basadas en reglas de negocio.

**Decisión**: Crear tabla `alertas_calidad` que persiste las alertas para el dashboard del Coordinador.

**Justificación**: Las alertas no son efímeras — el Coordinador debe ver, gestionar y resolver alertas históricas. Materializar permite consultas rápidas sin recalcular en cada request.

---

### DA-04: Preguntas configurables por catálogo

**Problema**: Las 5 preguntas de cada encuesta podrían evolucionar post-MVP.

**Decisión**: Crear tabla catálogo `preguntas_encuesta` con las preguntas, su dirección, y flag `activo`.

**Justificación**: Evita hardcodear preguntas en código. Permite A/B testing futuro, preguntas estacionales, y personalización sin rediseño.

---

### DA-05: NO modificar tablas certificadas

**Problema**: El esquema existente está certificado. Modificar tablas introduce riesgo.

**Decisión**: Las 6 nuevas tablas se vinculan al esquema existente exclusivamente mediante FKs. No se añaden columnas a `profesionales`, `solicitudes`, `atenciones` ni `usuarios`.

**Justificación**: Cumple directiva CTO. La integración se logra vía JOINs y FKs.

---

### DA-06: ICV aplica a Pacientes Y Profesionales

**Problema**: QUALITY_AND_ICV_POLICY y BUSINESS_DOMAIN_MODEL establecen que el ICV aplica a ambos roles.

**Decisión**: La tabla `indice_confianza` referencia `usuarios` (no solo profesionales), permitiendo ICV para ambos roles.

**Justificación**: Usar `usuario_id` como FK permite que tanto pacientes como profesionales tengan ICV, tal como dicta la política.

---

## 4. Nuevas Entidades

| # | Tabla | Tipo | Propósito | Slice |
|---|---|---|---|---|
| 1 | `preguntas_encuesta` | Catálogo | 10 preguntas configurables (5 pac→prof + 5 prof→pac) | 7.1 |
| 2 | `encuestas` | Transaccional | Encuesta bidireccional post-servicio | 7.1 |
| 3 | `respuestas_encuesta` | Transaccional | Respuesta individual por pregunta (1-5) | 7.1 |
| 4 | `indice_confianza` | Operativa | Snapshot actual del ICV por usuario (0-100) | 7.2 |
| 5 | `icv_historial` | Log | Registro de cada cambio al ICV con motivo y delta | 7.2 |
| 6 | `alertas_calidad` | Operativa | Alertas de calidad materializadas (roja/naranja/amarilla) | 7.3 |

**Total: 6 nuevas tablas. Esquema total: 35 existentes + 6 = 41 tablas.**

---

## 5. DER Conceptual

```mermaid
graph TB
    subgraph "MÓDULO EXISTENTE — CERTIFICADO"
        SOL["solicitudes"]
        ATE["atenciones"]
        PAC["pacientes"]
        PRO["profesionales"]
        USR["usuarios"]
    end

    subgraph "ÉPICA 07 — CALIDAD E ICV"
        ENC["encuestas"]
        PRE["preguntas_encuesta"]
        RES["respuestas_encuesta"]
        ICV["indice_confianza"]
        ICH["icv_historial"]
        ALC["alertas_calidad"]
    end

    SOL -->|1:1| ATE
    ATE -->|"1:2"| ENC
    USR -->|"1:N evaluador"| ENC
    USR -->|"1:N evaluado"| ENC
    PRE -->|"1:N"| RES
    ENC -->|"1:5"| RES
    USR -->|"1:1"| ICV
    ICV -->|"1:N"| ICH
    ENC -.->|"trigger"| ICH
    USR -->|"1:N"| ALC
    ICV -.->|"trigger"| ALC
```

---

## 6. DER Lógico

```mermaid
erDiagram
    encuestas {
        INT_UNSIGNED id PK
        INT_UNSIGNED atencion_id FK
        INT_UNSIGNED evaluador_usuario_id FK
        INT_UNSIGNED evaluado_usuario_id FK
        ENUM direccion
        DECIMAL puntuacion_promedio
        TEXT comentario_general
        TINYINT congelada
        VARCHAR motivo_congelamiento
        DATETIME fecha_creacion
    }

    preguntas_encuesta {
        INT_UNSIGNED id PK
        ENUM direccion
        VARCHAR codigo UK
        VARCHAR texto
        SMALLINT orden
        TINYINT activo
    }

    respuestas_encuesta {
        INT_UNSIGNED id PK
        INT_UNSIGNED encuesta_id FK
        INT_UNSIGNED pregunta_id FK
        TINYINT puntuacion
        DATETIME fecha_creacion
    }

    indice_confianza {
        INT_UNSIGNED id PK
        INT_UNSIGNED usuario_id FK_UK
        DECIMAL valor
        ENUM banda
        INT total_evaluaciones
        INT total_servicios
        INT racha_positiva
        DATETIME ultimo_calculo
    }

    icv_historial {
        BIGINT_UNSIGNED id PK
        INT_UNSIGNED icv_id FK
        DECIMAL valor_anterior
        DECIMAL valor_nuevo
        DECIMAL delta
        ENUM tipo_evento
        INT_UNSIGNED evento_referencia_id
        VARCHAR descripcion
        DATETIME fecha_creacion
    }

    alertas_calidad {
        INT_UNSIGNED id PK
        INT_UNSIGNED usuario_id FK
        ENUM nivel
        ENUM tipo_alerta
        VARCHAR titulo
        TEXT descripcion
        JSON contexto
        TINYINT resuelta
        DATETIME fecha_creacion
    }

    encuestas ||--o{ respuestas_encuesta : "contiene"
    preguntas_encuesta ||--o{ respuestas_encuesta : "responde"
    indice_confianza ||--o{ icv_historial : "historial"
```

---

## 7. Detalle de Tablas

### Tabla 36: `preguntas_encuesta`

> Catálogo configurable de preguntas de encuesta por dirección.

| Columna | Tipo | Null | Default | Constraint | Notas |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | NO | AUTO_INCREMENT | PK | |
| `direccion` | ENUM('paciente_a_profesional','profesional_a_paciente') | NO | | | Quién evalúa a quién |
| `codigo` | VARCHAR(50) | NO | | UNIQUE | Ej: `puntualidad_pac_prof` |
| `texto` | VARCHAR(500) | NO | | | Texto de la pregunta |
| `descripcion` | VARCHAR(255) | SÍ | NULL | | Tooltip/ayuda contextual |
| `orden` | SMALLINT UNSIGNED | NO | | | Orden de presentación |
| `activo` | TINYINT(1) | NO | 1 | | Activable/desactivable |
| `fecha_creacion` | DATETIME | NO | CURRENT_TIMESTAMP | | |
| `fecha_actualizacion` | DATETIME | NO | CURRENT_TIMESTAMP ON UPDATE | | |

**Índices**: PK(id), uq_preguntas_codigo(codigo), idx_preguntas_dir_activo(direccion,activo)

**Seeds iniciales (10 preguntas)**:

| Dir. | Código | Texto |
|---|---|---|
| pac→prof | `puntualidad_pp` | ¿El profesional inició el servicio a la hora acordada? |
| pac→prof | `trato_humano_pp` | ¿El profesional fue respetuoso, empático y claro? |
| pac→prof | `calidad_clinica_pp` | ¿El profesional atendió adecuadamente el motivo de consulta? |
| pac→prof | `higiene_pp` | ¿El profesional se presentó con vestimenta e higiene adecuadas? |
| pac→prof | `recomendacion_pp` | ¿Recomendaría a este profesional a familiares o conocidos? |
| prof→pac | `puntualidad_rp` | ¿El paciente estaba listo y disponible a la hora acordada? |
| prof→pac | `veracidad_rp` | ¿Los síntomas/condiciones coincidieron con la realidad clínica? |
| prof→pac | `trato_respeto_rp` | ¿El comportamiento del paciente y su familia fue apropiado? |
| prof→pac | `entorno_seguro_rp` | ¿El lugar tenía condiciones mínimas de seguridad e higiene? |
| prof→pac | `facilidad_rp` | ¿El paciente facilitó el acceso/conexión sin demoras? |

---

### Tabla 37: `encuestas`

> Encuesta bidireccional post-servicio. Cada atención genera exactamente 2 encuestas.

| Columna | Tipo | Null | Default | Constraint | Notas |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | NO | AUTO_INCREMENT | PK | |
| `atencion_id` | INT UNSIGNED | NO | | FK → atenciones(id) RESTRICT | |
| `evaluador_usuario_id` | INT UNSIGNED | NO | | FK → usuarios(id) RESTRICT | Quien responde |
| `evaluado_usuario_id` | INT UNSIGNED | NO | | FK → usuarios(id) RESTRICT | Quien es evaluado |
| `direccion` | ENUM('paciente_a_profesional','profesional_a_paciente') | NO | | | |
| `puntuacion_promedio` | DECIMAL(3,2) | SÍ | NULL | | Media de 5 respuestas (calculada) |
| `comentario_general` | TEXT | SÍ | NULL | | Comentario libre opcional |
| `congelada` | TINYINT(1) | NO | 0 | | §16: Congelada por sospecha de represalia |
| `motivo_congelamiento` | VARCHAR(255) | SÍ | NULL | | |
| `fecha_creacion` | DATETIME | NO | CURRENT_TIMESTAMP | | |

**Índices**: PK(id), uq_encuestas_atencion_dir(atencion_id,direccion), idx_encuestas_evaluador(evaluador_usuario_id), idx_encuestas_evaluado(evaluado_usuario_id), idx_encuestas_congelada(congelada), idx_encuestas_fecha(fecha_creacion)

**Constraints**: UNIQUE(atencion_id,direccion) — Máx. 1 encuesta por dirección por atención. CHECK(evaluador_usuario_id != evaluado_usuario_id) — Previene autoevaluación.

**FKs**: atencion_id → atenciones(id) RESTRICT; evaluador_usuario_id → usuarios(id) RESTRICT; evaluado_usuario_id → usuarios(id) RESTRICT

---

### Tabla 38: `respuestas_encuesta`

> Respuesta individual a cada pregunta.

| Columna | Tipo | Null | Default | Constraint | Notas |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | NO | AUTO_INCREMENT | PK | |
| `encuesta_id` | INT UNSIGNED | NO | | FK → encuestas(id) CASCADE | |
| `pregunta_id` | INT UNSIGNED | NO | | FK → preguntas_encuesta(id) RESTRICT | |
| `puntuacion` | TINYINT UNSIGNED | NO | | CHECK(1-5) | 1=Pésimo, 5=Excelente |
| `fecha_creacion` | DATETIME | NO | CURRENT_TIMESTAMP | | |

**Índices**: PK(id), uq_resp_enc_preg(encuesta_id,pregunta_id), idx_respuestas_pregunta(pregunta_id)

**FKs**: encuesta_id → encuestas(id) CASCADE; pregunta_id → preguntas_encuesta(id) RESTRICT

---

### Tabla 39: `indice_confianza`

> Snapshot actual del ICV de cada usuario (paciente o profesional).

| Columna | Tipo | Null | Default | Constraint | Notas |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | NO | AUTO_INCREMENT | PK | |
| `usuario_id` | INT UNSIGNED | NO | | FK UNIQUE → usuarios(id) CASCADE | 1:1 |
| `valor` | DECIMAL(5,2) | NO | 85.00 | CHECK(0-100) | ICV actual. Inicio: 85 |
| `banda` | ENUM('excelente','muy_bueno','bueno','en_observacion','riesgo') | NO | 'muy_bueno' | | Derivada del valor |
| `total_evaluaciones` | INT UNSIGNED | NO | 0 | | Encuestas recibidas |
| `total_servicios` | INT UNSIGNED | NO | 0 | | Servicios completados |
| `racha_positiva` | INT UNSIGNED | NO | 0 | | Consecutivos sin incidentes |
| `total_penalizaciones` | INT UNSIGNED | NO | 0 | | |
| `total_bonificaciones` | INT UNSIGNED | NO | 0 | | |
| `ultimo_calculo` | DATETIME | SÍ | NULL | | Timestamp último recálculo |
| `fecha_creacion` | DATETIME | NO | CURRENT_TIMESTAMP | | |
| `fecha_actualizacion` | DATETIME | NO | CURRENT_TIMESTAMP ON UPDATE | | |

**Índices**: PK(id), uq_icv_usuario(usuario_id), idx_icv_valor(valor), idx_icv_banda(banda)

**Bandas**: excelente(95-100), muy_bueno(85-94), bueno(70-84), en_observacion(50-69), riesgo(0-49)

---

### Tabla 40: `icv_historial`

> Log inmutable de cada cambio al ICV.

| Columna | Tipo | Null | Default | Constraint | Notas |
|---|---|---|---|---|---|
| `id` | BIGINT UNSIGNED | NO | AUTO_INCREMENT | PK | BIGINT por alto volumen |
| `icv_id` | INT UNSIGNED | NO | | FK → indice_confianza(id) CASCADE | |
| `valor_anterior` | DECIMAL(5,2) | NO | | | ICV antes |
| `valor_nuevo` | DECIMAL(5,2) | NO | | | ICV después |
| `delta` | DECIMAL(5,2) | NO | | | Diferencia (+/-) |
| `banda_anterior` | ENUM('excelente','muy_bueno','bueno','en_observacion','riesgo') | NO | | | |
| `banda_nueva` | ENUM('excelente','muy_bueno','bueno','en_observacion','riesgo') | NO | | | |
| `tipo_evento` | ENUM('encuesta_recibida','penalizacion_cancelacion','penalizacion_rechazo','penalizacion_ausencia','penalizacion_tardanza','bono_5_estrellas','bono_preferente','bono_racha','ajuste_coordinador','reset_manual') | NO | | | |
| `evento_referencia_id` | INT UNSIGNED | SÍ | NULL | | ID fuente |
| `evento_referencia_tabla` | VARCHAR(50) | SÍ | NULL | | Tabla fuente |
| `descripcion` | VARCHAR(500) | SÍ | NULL | | Descripción legible |
| `generado_por` | INT UNSIGNED | SÍ | NULL | FK → usuarios(id) SET NULL | NULL=sistema |
| `fecha_creacion` | DATETIME | NO | CURRENT_TIMESTAMP | | Inmutable |

**Índices**: PK(id), idx_icvh_icv(icv_id), idx_icvh_tipo(tipo_evento), idx_icvh_fecha(fecha_creacion), idx_icvh_ref(evento_referencia_tabla,evento_referencia_id)

---

### Tabla 41: `alertas_calidad`

> Alertas materializadas para el dashboard del Coordinador.

| Columna | Tipo | Null | Default | Constraint | Notas |
|---|---|---|---|---|---|
| `id` | INT UNSIGNED | NO | AUTO_INCREMENT | PK | |
| `usuario_id` | INT UNSIGNED | NO | | FK → usuarios(id) RESTRICT | |
| `nivel` | ENUM('roja','naranja','amarilla') | NO | | | Severidad |
| `tipo_alerta` | ENUM('icv_bajo','rechazos_excesivos','encuestas_pendientes','represalia_detectada','ausencia_profesional','patron_conflictivo') | NO | | | |
| `titulo` | VARCHAR(255) | NO | | | Resumen ejecutivo |
| `descripcion` | TEXT | SÍ | NULL | | Detalle |
| `contexto` | JSON | SÍ | NULL | | Datos estructurados |
| `evento_referencia_id` | INT UNSIGNED | SÍ | NULL | | |
| `evento_referencia_tabla` | VARCHAR(50) | SÍ | NULL | | |
| `resuelta` | TINYINT(1) | NO | 0 | | |
| `resuelta_por` | INT UNSIGNED | SÍ | NULL | FK → usuarios(id) SET NULL | |
| `fecha_resolucion` | DATETIME | SÍ | NULL | | |
| `notas_resolucion` | TEXT | SÍ | NULL | | |
| `fecha_creacion` | DATETIME | NO | CURRENT_TIMESTAMP | | |
| `fecha_actualizacion` | DATETIME | NO | CURRENT_TIMESTAMP ON UPDATE | | |

**Índices**: PK(id), idx_alertas_usuario(usuario_id), idx_alertas_nivel(nivel), idx_alertas_tipo(tipo_alerta), idx_alertas_resuelta(resuelta), idx_alertas_fecha(fecha_creacion)

**Reglas de generación**:

| Nivel | Tipo | Condición |
|---|---|---|
| 🔴 Roja | `icv_bajo` | ICV < 50 |
| 🔴 Roja | `represalia_detectada` | Ratings mutuos de 1★ |
| 🟠 Naranja | `rechazos_excesivos` | 3+ rechazos en mismo turno |
| 🟠 Naranja | `ausencia_profesional` | Profesional no se presenta |
| 🟡 Amarilla | `encuestas_pendientes` | 2+ encuestas sin responder |
| 🟡 Amarilla | `patron_conflictivo` | Múltiples cancelaciones o ratings de 1★ |

---

## 8. Relaciones y Cardinalidades

### Matriz de Cardinalidades (nuevas relaciones)

| Relación | Cardinalidad | Constraint |
|---|---|---|
| atenciones → encuestas | 1:2 | FK + UNIQUE(atencion_id, direccion) |
| usuarios → encuestas (evaluador) | 1:N | FK |
| usuarios → encuestas (evaluado) | 1:N | FK |
| encuestas → respuestas_encuesta | 1:N (exactamente 5) | FK + UNIQUE(encuesta_id, pregunta_id) |
| preguntas_encuesta → respuestas_encuesta | 1:N | FK |
| usuarios → indice_confianza | 1:1 | FK UNIQUE |
| indice_confianza → icv_historial | 1:N | FK |
| usuarios → alertas_calidad | 1:N | FK |

---

## 9. Estrategia del ICV

### ¿Dónde se almacena?

| Dato | Tabla | Propósito |
|---|---|---|
| Valor actual (snapshot) | `indice_confianza.valor` | Consulta rápida para MCAI y dashboards |
| Banda actual | `indice_confianza.banda` | Filtrado rápido por severidad |
| Historial de cambios | `icv_historial` | Auditoría, gráficos de evolución, analytics |
| Media estrellas (legacy) | `profesionales.calificacion_promedio` | Visible al paciente como "estrellas" |

### ¿Cuándo se recalcula?

| Evento | Recálculo | Prioridad |
|---|---|---|
| Encuesta recibida | ✅ Síncrono (MVP) | Normal |
| Cancelación tardía de profesional | ✅ Inmediato en transacción | Alta |
| Rechazo tácito (timeout 15 min) | ✅ Inmediato vía CRON | Alta |
| Paciente ausente confirmado | ✅ Inmediato en transacción | Alta |
| Bono por racha de 20 servicios | ✅ En transacción del servicio 20 | Normal |
| Ajuste manual del Coordinador | ✅ Inmediato | Alta |

### Estrategia MVP: Recálculo Síncrono On-Write

```
INSERT encuesta → INSERT respuestas → UPDATE indice_confianza → INSERT icv_historial
(todo dentro de la misma transacción MySQL)
```

### Estrategia de Auditoría

Cada cambio al ICV genera un registro en `icv_historial` con valor anterior/nuevo, delta, tipo de evento, referencia al registro fuente, timestamp inmutable y actor.

---

## 10. Flujo de Actualización del ICV

### Flujo 1: Encuesta Completada

```mermaid
sequenceDiagram
    participant U as Usuario
    participant API as Backend API
    participant DB as MySQL
    participant ICV as Motor ICV

    U->>API: POST /encuestas (respuestas 1-5)
    API->>DB: BEGIN TRANSACTION
    API->>DB: INSERT encuesta
    API->>DB: INSERT respuestas_encuesta (×5)
    API->>DB: UPDATE encuesta SET puntuacion_promedio
    API->>ICV: calcularNuevoICV(usuario_evaluado)
    ICV->>DB: SELECT valor FROM indice_confianza
    ICV-->>ICV: Aplicar fórmula ponderada
    ICV->>DB: UPDATE indice_confianza SET valor, banda
    ICV->>DB: INSERT icv_historial

    alt ICV menor a 50
        ICV->>DB: INSERT alertas_calidad nivel=roja
    end

    alt Represalia detectada
        ICV->>DB: UPDATE encuestas SET congelada=1
        ICV->>DB: INSERT alertas_calidad represalia
    end

    API->>DB: COMMIT
    API-->>U: HTTP 200 OK
```

### Flujo 2: Penalización Automática

```mermaid
sequenceDiagram
    participant CRON as CRON/Sistema
    participant DB as MySQL
    participant ICV as Motor ICV

    CRON->>DB: Detectar timeout/cancelación/ausencia
    CRON->>DB: BEGIN TRANSACTION
    CRON->>ICV: aplicarPenalizacion(usuario, tipo, delta)
    ICV->>DB: UPDATE indice_confianza SET valor = valor - delta
    ICV->>DB: INSERT icv_historial
    ICV->>DB: Evaluar y generar alertas
    CRON->>DB: COMMIT
```

---

## 11. Compatibilidad con Módulos Existentes

| Módulo existente | Integración EPIC 07 | ¿Modifica tabla? |
|---|---|---|
| **usuarios** | FK desde `indice_confianza`, `encuestas`, `alertas_calidad` | ❌ No |
| **profesionales** | `calificacion_promedio` coexiste con ICV | ❌ No |
| **pacientes** | ICV del paciente vía `indice_confianza.usuario_id` | ❌ No |
| **solicitudes** | Referencia indirecta vía atenciones | ❌ No |
| **atenciones** | FK desde `encuestas.atencion_id` | ❌ No |
| **auditoria** | Motor ICV usa `icv_historial` (tabla propia) | ❌ No |
| **tabla_estados** | Nuevos estados via INSERT (sin ALTER) | ❌ No |
| **configuracion** | Nuevas claves via INSERT (sin ALTER) | ❌ No |

> [!IMPORTANT]
> **Cero tablas certificadas modificadas.** Todas las integraciones son via FKs desde las nuevas tablas.

### Nuevas claves de configuración propuestas

| Clave | Valor | Tipo | Categoría |
|---|---|---|---|
| `icv_valor_inicial` | 85 | integer | calidad |
| `icv_umbral_rojo` | 50 | integer | calidad |
| `icv_umbral_observacion` | 70 | integer | calidad |
| `icv_umbral_bueno` | 85 | integer | calidad |
| `icv_umbral_excelente` | 95 | integer | calidad |
| `icv_penalizacion_cancelacion` | 10 | integer | calidad |
| `icv_penalizacion_ausencia` | 15 | integer | calidad |
| `icv_penalizacion_rechazo` | 2 | integer | calidad |
| `icv_bono_5_estrellas` | 1 | integer | calidad |
| `icv_bono_preferente` | 2 | integer | calidad |
| `icv_bono_racha` | 5 | integer | calidad |
| `icv_racha_umbral` | 20 | integer | calidad |
| `max_encuestas_pendientes` | 3 | integer | calidad |
| `icv_rechazos_riesgo_7dias` | 5 | integer | calidad |

---

## 12. Índices y Rendimiento

### Consultas Críticas

| Consulta | Frecuencia | Índices utilizados |
|---|---|---|
| MCAI: `ORDER BY icv.valor DESC` | Muy alta | `idx_icv_valor` |
| Dashboard: Profesionales por banda | Alta | `idx_icv_banda` |
| Dashboard: Alertas activas | Alta | `idx_alertas_resuelta` + `idx_alertas_nivel` |
| Encuestas pendientes por usuario | Alta | `idx_encuestas_evaluador` + `uq_encuestas_atencion_dir` |
| Historial ICV (gráfico evolución) | Media | `idx_icvh_icv` + `idx_icvh_fecha` |
| Represalias (encuestas congeladas) | Baja | `idx_encuestas_congelada` |

### Crecimiento Esperado (1 año)

| Tabla | Crecimiento | Justificación |
|---|---|---|
| `preguntas_encuesta` | ~10-20 (estable) | Catálogo |
| `encuestas` | ~2× servicios | 2 por atención |
| `respuestas_encuesta` | ~10× servicios | 5 × 2 por atención |
| `indice_confianza` | = usuarios activos | 1:1 |
| `icv_historial` | ~5-10× servicios | Múltiples eventos |
| `alertas_calidad` | ~5-10% servicios | Solo atípicos |

### Impacto sobre MVP

| Aspecto | Impacto | Mitigación |
|---|---|---|
| JOINs en MCAI | Bajo — 1 JOIN | `idx_icv_valor` |
| Escritura transaccional | Bajo — 7 INSERTs + 1 UPDATE | InnoDB, <50ms |
| Espacio en disco | Bajo — ~10 KB/servicio | InnoDB compresión |

---

## 13. Migraciones SQL Propuestas

> [!CAUTION]
> Scripts a continuación son **propuestas** para revisión CTO. No se han ejecutado.

### Archivos propuestos

| # | Archivo | Propósito |
|---|---|---|
| 1 | `004_epic07_calidad_icv.sql` | CREATE TABLE × 6 + seeds preguntas |
| 2 | `005_epic07_seeds_icv.sql` | INSERT ICV para usuarios existentes + config keys |

---

## 14. Riesgos

| # | Riesgo | Prob. | Impacto | Mitigación |
|---|---|---|---|---|
| 1 | Crecimiento `icv_historial` | Media | Medio | BIGINT PK, particionamiento futuro, purga +2 años |
| 2 | Recálculo ICV en transacción con alta concurrencia | Baja (MVP) | Alto | Síncrono MVP; job queue post-MVP sin cambio de schema |
| 3 | Fórmula ICV no definida en QUALITY_AND_ICV_POLICY | Alta | Medio | Backend implementa fórmula configurable; pesos en `configuracion` |
| 4 | Falsos positivos en detección de represalias | Baja | Medio | Congelamiento + alerta para revisión humana |
| 5 | Consistencia histórica si cambian preguntas | Baja | Bajo | Soft-delete (flag `activo`), FK RESTRICT previene DELETE |
| 6 | Encuestas huérfanas si se elimina atención | Muy baja | Alto | FK RESTRICT en `encuestas.atencion_id` |

---

## 15. Compatibilidad Futura

| Evolución | Soportada | Mecanismo |
|---|---|---|
| Dashboards avanzados | ✅ | Consultas sobre `icv_historial` + `encuestas` |
| Machine Learning | ✅ | `icv_historial` = serie temporal. `respuestas_encuesta` = features |
| Recomendaciones | ✅ | ICV + dimensiones permiten matching por perfil de calidad |
| Analítica | ✅ | 3FN permite cualquier agregación SQL |
| Big Data | ✅ | Tablas log append-only, exportables a data lake |
| Versionado ICV | ✅ | `icv_historial` con timestamp y delta |
| Reportes históricos | ✅ | Series temporales completas |
| Nuevas dimensiones | ✅ | INSERT en `preguntas_encuesta` sin ALTER |
| Encuestas por especialidad | ✅ | Futuro: agregar FK `especialidad_id` a preguntas |
| Pesos configurables | ✅ | Futuro: agregar columna `peso` a preguntas |
| A/B testing encuestas | ✅ | Flag `activo` para versionar |

---

## Declaración de Estado

```
╔══════════════════════════════════════════════════════════════╗
║                                                              ║
║   EPIC_07_DATA_MODEL v1.0                                    ║
║                                                              ║
║   Tablas nuevas propuestas:     6                            ║
║   Tablas existentes modificadas: 0                           ║
║   Migraciones propuestas:       2                            ║
║   Restricción CTO cumplida:     ✅                           ║
║   Normalización 3FN:            ✅                           ║
║   Compatibilidad módulos:       ✅                           ║
║                                                              ║
║   ESTADO: 📋 PENDIENTE APROBACIÓN CTO                       ║
║                                                              ║
║   Siguiente paso: Aprobación CTO → Generar migraciones      ║
║   → Backend implementa Vertical Slice 7.1                    ║
║                                                              ║
╚══════════════════════════════════════════════════════════════╝
```
