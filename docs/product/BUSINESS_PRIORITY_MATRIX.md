# BUSINESS PRIORITY MATRIX

Esta matriz clasifica y evalúa matemáticamente las capacidades del negocio (*Business Capabilities*) para garantizar que los recursos de desarrollo se inviertan exclusivamente en lo que desbloquea la viabilidad operativa y financiera de VitaHome.

---

## 1. Clasificación de Capacidades de Negocio

| Capacidad de Negocio | Clasificación Estratégica | Justificación de Negocio |
| :--- | :--- | :--- |
| **Triage Clínico y Solicitud (Patient App)** | 🔴 **Crítica para Go-Live** | Es la boca del embudo de ventas. Sin una forma digital de solicitar el médico, no existe el negocio transaccional. |
| **Asignación y Logística (Operations Hub)** | 🔴 **Crítica para Go-Live** | Motor central. Es la capacidad de unir la demanda (enfermedad) con la oferta (médico) asegurando que ocurra físicamente. |
| **Pasarela de Pagos (Hold & Capture)** | 🔴 **Crítica para Go-Live** | Evita el fraude y la falta de liquidez. Si el médico no tiene garantía de pago, no viaja. Si VitaHome no cobra, muere. |
| **Historia Clínica y Emisión de Recetas** | 🔴 **Crítica para Go-Live** | Obligación legal y regulatoria (Compliance Minsalud). Además, es el entregable médico físico que cura al paciente. |
| **Dashboard del Paciente (Tracking/ETA)** | 🟡 **Importante** | Altamente necesario para mitigar la ansiedad característica del sector salud, previniendo llamadas de pánico a soporte. |
| **Encuestas NPS Automatizadas** | 🟢 **Diferenciadora** | Nos separa de un servicio tradicional de EPS. Permite depurar inmediatamente a médicos que no cumplen el estándar Premium. |
| **Expediente Médico Longitudinal** | 🟢 **Diferenciadora** | Que el paciente tenga acceso histórico a sus recetas y laboratorios genera *Lock-in* y alta retención. |
| **Tarificación Dinámica Algorítmica** | ⚪ **Post-MVP** | Es demasiado complejo calibrarlo en la Fase 1 sin datos históricos. Mejor iniciar con una tarifa plana predecible. |
| **Integración B2B (Seguros y EPS)** | ⚪ **Post-MVP** | Los ciclos de venta B2B y las integraciones tecnológicas legacy retrasarían el Go-Live 8 meses. El MVP debe ser pago Out-of-Pocket. |
| **Agendamiento de Laboratorios a Domicilio** | ⚪ **Post-MVP** | Agrega una capa logística externa (cadena de frío, muestras biológicas) que pone en riesgo el foco en consulta médica general. |

---

## 2. Priorización Detallada

*(Escala de Evaluación: 1 Bajo a 5 Alto)*

### A. Triage Clínico y Pago Tokenizado
*   **Impacto Negocio:** 5 (Generación directa de ingresos).
*   **Complejidad:** 2 (Formularios y APIs de terceros).
*   **Riesgo:** 3 (Bajo riesgo médico si las reglas de exclusión de emergencias son claras).
*   **Dependencia:** Ninguna. (Inicia el flujo).
*   **Urgencia:** 5
*   **Valor Paciente:** 5 (Acceso inmediato a la salud).
*   **Valor Profesional:** 3 (Filtro previo que le garantiza un entorno seguro).
*   **Valor VitaHome:** 5 (Ingreso bruto asegurado).

### B. Módulo de Redacción de HC y Emisión de Receta Electrónica
*   **Impacto Negocio:** 5 (Requisito regulatorio ineludible).
*   **Complejidad:** 4 (Firmas digitales, PDFs, diccionarios de CIE-10/medicamentos).
*   **Riesgo:** 5 (Altísimo riesgo por mala praxis, requiere trazabilidad perfecta).
*   **Dependencia:** Media (Depende de Triage y Asignación).
*   **Urgencia:** 5
*   **Valor Paciente:** 5 (El diagnóstico y la cura a su dolor).
*   **Valor Profesional:** 5 (Su escudo legal; si no puede documentar, no trabaja).
*   **Valor VitaHome:** 5 (Protección legal y auditoría de calidad).

### C. Matching, Asignación Operativa y Geolocation
*   **Impacto Negocio:** 5 (Corazón logístico).
*   **Complejidad:** 5 (Concurrencia, WebSockets, APIs de Mapas, Estados dinámicos).
*   **Riesgo:** 4 (Fallas en red móvil dejan al médico "perdido").
*   **Dependencia:** Alta (Depende de la oferta activa en la app de médicos).
*   **Urgencia:** 5
*   **Valor Paciente:** 4 (Saber que el médico *existe* y va a su casa).
*   **Valor Profesional:** 4 (Optimiza combustible y tiempo).
*   **Valor VitaHome:** 4 (Reduce costos de Call Center).

### D. Operations Dashboard (Consola del Coordinador Clínico)
*   **Impacto Negocio:** 4 (Salvavidas operativo).
*   **Complejidad:** 3 (Vistas de solo lectura y overrides de base de datos).
*   **Riesgo:** 1 (Herramienta interna, segura).
*   **Dependencia:** Alta (Necesita que el Triage y el Médico existan).
*   **Urgencia:** 4 (Es el Plan B cuando falla el sistema automático).
*   **Valor Paciente:** 2 (Invisible para él, pero lo salva si algo se traba).
*   **Valor Profesional:** 3 (Soporte directo en ruta).
*   **Valor VitaHome:** 5 (Escalabilidad operativa manual antes de la IA).

### E. Módulo Enterprise B2B (Seguros)
*   **Impacto Negocio:** 5 (Generador de volumen masivo a mediano plazo).
*   **Complejidad:** 5 (Validación de pólizas legacy, reglas de copagos complejas).
*   **Riesgo:** 2 (Menos riesgo operativo, alto riesgo de retraso).
*   **Dependencia:** Alta (Legal, Comercial y Finanzas).
*   **Urgencia:** 1
*   **Valor Paciente:** 5 (Consulta gratis o muy barata).
*   **Valor Profesional:** 3 (Tarifas B2B suelen tener menores márgenes).
*   **Valor VitaHome:** 4 (Tracción y flujo de caja constante, pero facturación a 90 días).
