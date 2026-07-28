# GO-LIVE ROADMAP

## 1. Roadmap Oficial hacia el Primer Paciente Real

Este Roadmap prioriza las capacidades funcionales (Business Capabilities) que permiten a VitaHome operar, facturar y curar, desde el estado actual (Backend y APIs desarrolladas) hasta el Go-Live.

### Milestone 1: Capacidad de Demanda y Captura Financiera (Semanas 1-3)
**Objetivo:** El paciente puede pedir ayuda y nosotros podemos asegurar el pago.
*   **Identidad y Acceso:** PWA Frontend conectado al Core Auth para login y registro sin fricción (OTP/Magic Links si es posible).
*   **Triage Clínico (Ingreso):** Formulario de selección de síntomas integrado con validación de zonas de cobertura.
*   **Motor de Pagos (MVP):** Integración del procesador de pagos para tokenizar tarjetas y retener el monto de la consulta (Hold) al crear la solicitud.

### Milestone 2: Capacidad de Asignación y Control Operativo (Semanas 4-6)
**Objetivo:** VitaHome empareja la demanda con la oferta médica bajo supervisión humana.
*   **Consola de Operaciones (Dispatch):** Interfaz para los Coordinadores Clínicos donde ven las solicitudes entrantes en tiempo real.
*   **Asignación de Profesionales:** Lógica (manual al inicio, asistida luego) para enviar la solicitud a la app del médico.
*   **Recepción Médica:** Frontend del Profesional para visualizar el requerimiento, aceptar el caso y activar el modo "En Camino".

### Milestone 3: Capacidad Logística y Prestación del Servicio (Semanas 7-8)
**Objetivo:** El médico llega a la casa, atiende legalmente y factura.
*   **Geolocalización In-App:** Transmisión de coordenadas básicas del médico al Dashboard del Paciente.
*   **Documentación Clínica (SOAP):** Interfaz en la app del profesional para redactar la historia clínica en el domicilio.
*   **Generación de Recetas:** Emisión de receta en PDF con firma digital básica.
*   **Captura de Fondos:** Gatillo automatizado que convierte la retención (Hold) en cobro efectivo al marcar "Atención Finalizada".

### Milestone 4: Auditoría y Certificación (Semana 9-10)
**Objetivo:** Pruebas controladas y validación legal antes de la apertura masiva.
*   **Dry-Run Clínico:** Simulacro operativo con actores (pacientes ficticios) y médicos reales en terreno. Pruebas de estrés de la red 4G de los médicos.
*   **Firma de Consentimientos:** Implementación final de Términos y Condiciones obligatorios previos al triage.
*   **Feedback Loop:** Implementación del sistema de Encuesta de Satisfacción en el Patient Dashboard.

---

## 2. Roadmap 2026–2027 (Por Fases Geográficas)

VitaHome crecerá por anillos concéntricos, asegurando la calidad antes de abarcar volumen.

### Fase 1: Go-Live Barranquilla (Q3 2026)
*   **Objetivo:** Validar la viabilidad operativa (Unit Economics positivos por atención) y el Product-Market Fit en un entorno densamente poblado y controlado.
*   **Capacidades Necesarias:**
    *   Flujo B2C completo (Paciente -> Coordinador -> Médico).
    *   Operación logística apoyada en un HUB central (Intervención humana alta).
*   **Criterios de Éxito:**
    *   NPS (Net Promoter Score) consistente > 85.
    *   Tiempo promedio de llegada del médico < 50 minutos.
    *   Primeros 500 servicios completados sin incidentes médicos o legales.

### Fase 2: Expansión Atlántico (Q4 2026)
*   **Objetivo:** Testear la escalabilidad de la logística y algoritmos de ruteo al expandir la cobertura hacia zonas suburbanas (Puerto Colombia, Soledad, Malambo).
*   **Capacidades Necesarias:**
    *   Algoritmos de enrutamiento y asignación automatizada basados en zonas/sectores.
    *   Tarificación dinámica por distancia (Costos extra por viáticos).
*   **Criterios de Éxito:**
    *   Mantenimiento del SLA de llegada (< 60 min en suburbios).
    *   Crecimiento del 150% en la base de profesionales activos recurrentes.

### Fase 3: Escalamiento Regional (Costa Caribe) (Q1-Q2 2027)
*   **Objetivo:** Replicar el modelo probado en nuevos núcleos urbanos masivos (Cartagena, Santa Marta), manteniendo la operación centralizada desde Barranquilla.
*   **Capacidades Necesarias:**
    *   Desarrollo de integraciones B2B (Módulo Enterprise) orientadas a turismo/hotelería de la costa.
    *   Triage algorítmico (IA) para derivación automática y reducción de carga del Coordinador.
    *   Integración con cadenas de farmacias regionales para envío directo de medicamentos.
*   **Criterios de Éxito:**
    *   Multiplicar el volumen general x4.
    *   Lograr que el 30% de los ingresos provengan del sector asegurador o turístico (B2B2C).

### Fase 4: Cobertura Nacional (Colombia) (Q3-Q4 2027)
*   **Objetivo:** Posicionar a VitaHome como la marca número uno indiscutible de HealthTech a domicilio en Colombia, entrando a Bogotá, Medellín y Cali.
*   **Capacidades Necesarias:**
    *   Soporte multi-tenant regional para Coordinadores (Operaciones distribuidas por ciudad).
    *   Gestión avanzada de suscripciones y membresías para pacientes crónicos.
    *   Integración nativa al ecosistema Minsalud y EPS como prestadores validados.
*   **Criterios de Éxito:**
    *   Market Share dominante en el sector Out-of-pocket de urgencias menores a domicilio.
    *   Rentabilidad neta (EBITDA > 15%).
