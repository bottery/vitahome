# 🏗️ Arquitectura Técnica - Slice PS-001: Dashboard del Paciente

**Estado:** 🟢 AUTORIZADO POR CTO  
**Slice:** PS-001 (Patient Dashboard)

Este documento define la arquitectura técnica estricta para la implementación del Dashboard del Paciente, garantizando el cumplimiento del *PRODUCT_BIBLE*, el *MANIFESTO*, y el *VOS-001*.

---

## 1. Arquitectura MVC

El diseño se apega al estándar *Zero-Bloatware* del Framework Core de VitaHome.

- **Rutas (Router):**
  - `GET /paciente/dashboard` -> `PatientDashboardController@index`
  - `GET /api/paciente/dashboard/status` -> `PatientDashboardController@statusSync` (Endpoint ligero para polling de ETA/Estado).

- **Middleware:**
  - `AuthMiddleware` (Garantiza sesión iniciada).
  - `PacienteMiddleware` (Garantiza el rol estricto de paciente/titular).

- **Controller:**
  - `PatientDashboardController`: Controlador extremadamente delgado. Su única función es invocar al Service, recibir el `stdClass`/`array` de datos y pasarlo a la vista sin mutaciones, respetando el `ADR-011` (Variables de vista reservadas).

- **Service (Capa de Negocio):**
  - `PatientDashboardService`: Único responsable de orquestar y consolidar la información. Posee el método principal `getDashboardSnapshot(int $pacienteId)`.

- **Modelos Involucrados (Vía JOINs):**
  - `AtencionModel`, `ProfesionalModel`, `AlertaModel`, `DocumentoModel`. (El Service consumirá consultas consolidadas desde el Modelo principal para evitar N+1).

- **View:**
  - `views/patient/dashboard/index.php`. Integrada en el layout principal de la PWA.

- **Componentes Reutilizables (Vistas Parciales):**
  - `components/patient/hero-atencion-activa.php`
  - `components/patient/timeline-tracker.php`
  - `components/patient/profesional-card.php`
  - `components/shared/alert-banner.php`

---

## 2. Contrato de Datos Oficial

El `PatientDashboardService` retornará un único array asociativo estandarizado. El controlador inyectará este objeto inmutable en la vista.

```json
{
  "paciente": {
    "nombre_corto": "Juan",
    "id_hash": "a8f9c2..."
  },
  "alertas_globales": [
    {
      "prioridad": "high",
      "tipo": "pago_requerido",
      "mensaje": "Tienes un copago pendiente de $15.000",
      "accion": "/pagos/checkout/123"
    }
  ],
  "atencion_activa": {
    "existe": true,
    "id": 458,
    "servicio": "Consulta Medicina General",
    "estado": { "codigo": "en_camino", "badge": "warning", "nombre": "En camino a su domicilio" },
    "timeline": {
      "paso_actual": 3,
      "total_pasos": 5,
      "descripcion_corta": "El médico va en camino"
    },
    "eta_minutos": 12,
    "profesional": {
      "nombre": "Dr. Carlos Ruiz",
      "especialidad": "Medicina General",
      "registro_medico": "RM-45892",
      "foto_url": "/storage/avatars/prof_458.jpg",
      "calificacion": 4.9
    },
    "proximo_paso_paciente": null
  },
  "acciones_rapidas": [
    { "icono": "plus-circle", "label": "Nueva Cita", "url": "/paciente/solicitar" }
  ],
  "historial_reciente": [
    { "id": 412, "fecha": "2026-06-20", "servicio": "Laboratorio", "estado": "Finalizado" }
  ],
  "notificaciones_badge": {
    "encuestas_pendientes": 1,
    "documentos_nuevos": 0
  }
}
```

---

## 3. Reglas de Negocio Específicas del Dashboard

- **Priorización de Atención Activa:** Si el paciente tiene más de una atención en estados no finalizados, el dashboard mostrará en la tarjeta principal (Hero) aquella que tenga el estado operativo más avanzado (ej. "En Camino" tiene prioridad sobre "Validando").
- **Estados Empty:** Si `"atencion_activa.existe" == false`, la vista debe colapsar el Hero y expandir visualmente la sección de "Acciones Rápidas" y "Solicitar Nuevo Servicio".
- **Bloqueo por Alertas:** Las alertas de tipo `high` (críticas, como bloqueos de cuenta o pagos vencidos) deben renderizarse siempre en la parte superior y colorearse en rojo (`danger`), desactivando la capacidad de solicitar nuevos servicios si así lo dicta la regla base.

---

## 4. Integraciones Inter-Módulos

- **Operations:** El Service lee la tabla transaccional de atenciones que es gestionada directamente por el Coordinador. Si el Coordinador fuerza un retraso, el ETA se actualiza automáticamente.
- **Professional:** Consume indirectamente las marcas de tiempo (timestamps) de llegada e inicio inyectadas por el profesional desde su propia aplicación PWA.
- **Enterprise:** Verifica saldos o bloqueos de pólizas desde el modelo de validación corporativo (inyectado en el bloque `alertas_globales`).
- **Network (Futuro):** El array de `historial_reciente` y `atencion_activa` usará polimorfismo para soportar proveedores externos sin alterar el contrato.

---

## 5. Seguridad y Protección de Datos Clínicos

- **Autorización por Fila (Row-level Security):** El `PatientDashboardService` recibirá siempre el `$pacienteId` inyectado por el `SessionHelper`. Toda consulta SQL obligatoriamente filtrará `WHERE paciente_id = ?`.
- **Privacidad de Documentos:** El Dashboard no devuelve los documentos en el payload inicial. Solo indica un contador (`documentos_nuevos`). La descarga requerirá un endpoint protegido secundario.
- **Enmascaramiento:** El teléfono o datos de contacto directo del profesional NO viajarán en el payload para proteger la privacidad; toda comunicación deberá hacerse mediante el enrutador de mensajes.

---

## 6. Estrategia de Performance y Tiempos de Respuesta

- **Cero N+1 Queries (Mandatorio):** La consulta principal del Dashboard utilizará un único `SELECT ... JOIN` apuntando a `atenciones`, `estados`, y `profesionales` filtrando por las atenciones activas. Está prohibido iterar atenciones en el controlador y hacer consultas por cada una para buscar a su médico.
- **Polling Inteligente:** Para mantener la inmediatez sin tumbar el servidor (hosting compartido), el frontend PWA implementará un sondeo progresivo. Si la atención está en "Validando", hará ping cada 60 segundos. Si pasa a "En Camino", el ping bajará a 15 segundos para el ETA.
- **Caché en Frontend:** Los catálogos estáticos y la foto del profesional utilizarán políticas de caché del navegador (`Cache-Control: public, max-age=86400`).

---

## 7. Riesgos Técnicos y Mitigaciones

| Riesgo Identificado | Impacto | Estrategia de Mitigación |
|---|---|---|
| **Sobrecarga por Polling AJAX** | Caída del servidor por peticiones recurrentes de ETA. | Limitar el polling del estado (endpoint `/api/paciente/dashboard/status`) a una consulta extremadamente liviana que solo retorne un hash numérico. Si el hash cambia, se recarga el objeto completo. |
| **Colisión de Variables en Vista** | Renderizado en blanco de la PWA. | Estricto cumplimiento del `ADR-011` y `CONTRACT_VALIDATION_POLICY`. Variables encapsuladas limpiamente. |
| **Carrera de Estados (Race Condition)**| El paciente ve "En camino" pero la cita fue cancelada. | El controlador debe asegurar la inmutabilidad de la lectura. Si el modelo devuelve un estado terminal, el frontend debe forzar refresco total. |

---

## 8. Estrategia QA (Integration & Contract Gates)

El equipo de QA Architecture deberá validar lo siguiente antes de aceptar el Slice en Staging:
1. **Auditoría de Contrato:** Comprobar mediante un test que el `PatientDashboardService` devuelve un arreglo asociativo o `stdClass` que cumpla matemáticamente con el payload descrito en el Punto 2.
2. **Revisión de Nomenclatura:** Asegurar que no se envíe la clave `data` ni `view` a la plantilla de renderizado.
3. **Auditoría de Consultas:** Verificar en los logs de la BD (o Explain Plan) que al abrir el Dashboard se ejecuten un máximo de 3 consultas (Usuario, Atención Activa, Historial) sin iteraciones (loops).

---
*Fin del Documento de Arquitectura Slice PS-001*
