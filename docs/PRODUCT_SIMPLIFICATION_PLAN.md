# PRODUCT SIMPLIFICATION PLAN

¿Qué cancelamos, qué posponemos y qué aprobamos?

## 1. Lo que Cancelaría Definitivamente (Kill)
- **El flujo de Asignación Manual (MCAI UI):** Mantendría el motor lógico por debajo, pero destruiría la UI donde el coordinador elige al médico. Eso debe morir para ser reemplazado por radiodifusión automática (Auto-Dispatch).
- **El flujo de Envío de Comprobantes por WhatsApp:** Se prohíbe comercialmente operar así. No hay Go-Live si eso no se destruye.

## 2. Lo que Movería a Futuras Versiones (Postpone a V1.1 o V2.0)
*Funcionalidades bonitas pero que no frenan el negocio central.*
- **Beneficiarios Familiares (`C-PAC-002`):** Por ahora, que cada miembro de la familia cree su propia cuenta o el titular pida la visita a su nombre.
- **Agenda Compleja Autónoma (`C-PRO-002`):** Construir calendarios con bloqueos recurrentes es difícil. Por ahora, un simple switch "Estoy Disponible / Estoy Ocupado" (Toggle On/Off) es suficiente para el V1.0.
- **Encuestas In-App (CQTP):** Enviar un Typeform automático por WhatsApp al cerrar la atención es 100 veces más barato y rápido que construir un motor de encuestas nativo. Se aplaza.
- **Reportes Gerenciales y BI:** Explotar la base de datos con Metabase, Looker Studio o Tableau conectado como réplica. No escribir código PHP para pintar gráficas.
- **Vademécum Completo e Interacciones:** Exige integración con APIs médicas de terceros. Se pospone a V1.1. Por ahora, texto libre bajo responsabilidad médica.

## 3. Matriz de Priorización Crítica (Lo que Apruebo)

| Funcionalidad | Valor Usuario | Valor Negocio | Urgencia | Complejidad | Decisión CPO |
|---------------|---------------|---------------|----------|-------------|--------------|
| **Checkout In-App (Stripe/Wompi)** | ALTO | CRÍTICO | CRÍTICA | MEDIA | **APROBAR** |
| **Auto-Dispatch (Ping Automático)** | ALTO | CRÍTICO | CRÍTICA | ALTA | **APROBAR** |
| **Triage (Filtro Red Flags)** | CRÍTICO | ALTO | CRÍTICA | BAJA | **APROBAR** |
| **Botón No-Show SOS** | ALTO | ALTO | ALTA | BAJA | **APROBAR** |
