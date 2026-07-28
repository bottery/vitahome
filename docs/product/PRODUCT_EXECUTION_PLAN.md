# PRODUCT EXECUTION PLAN

Este plan de ejecución traduce el Roadmap Oficial en hitos tangibles para los próximos 6 meses. Su objetivo es dirigir al equipo de ingeniería y operaciones hacia la meta única: **Cobrar por atender al primer paciente real bajo estándares premium.**

---

## Principio Rector de Ejecución
A partir de este momento, **se congela la creación de Arquitectura Técnica y Bases de Datos teóricas**. Cada Sprint debe entregar código visual y funcional que un usuario final (Paciente, Coordinador o Médico) pueda operar en su navegador o dispositivo móvil. Si no genera ingreso o reduce un riesgo de mala praxis, no entra al Sprint.

---

## Fase 1: Minimum Viable Transaction (Mes 1)
**Objetivo del Ciclo:** Lograr el flujo transaccional "Happy Path" completo, sin casos de borde ni escenarios excepcionales complejos.

*   **Hito 1.1 - Patient PWA MVP:** Construcción en código frontend de las pantallas de Triage (selección de síntomas), confirmación de dirección y captura segura de Tarjeta de Crédito (Tokenización).
*   **Hito 1.2 - Professional PWA MVP:** Construcción de la bandeja de entrada del médico ("Nueva Solicitud en tu zona"), botón de aceptar, y formulario simple para redactar las notas SOAP de la historia clínica.
*   **Hito 1.3 - Core Payments Flow:** Orquestación backend real que conecte el Hito 1.1 con un proveedor de pagos (ej. Stripe), logrando retener $X al crear la solicitud y capturarlos al finalizar.

**Criterio de Éxito del Mes 1:** Un desarrollador y un tester pueden hacer un pedido de prueba y generar un cobro en una tarjeta real.

---

## Fase 2: Operations Override (Mes 2)
**Objetivo del Ciclo:** Construir el "freno de emergencia" y el control manual del negocio. Los algoritmos no serán perfectos el día 1; los humanos deben poder intervenir.

*   **Hito 2.1 - Dispatch Dashboard:** Interfaz web para Coordinadores. Tabla de mando mostrando todas las solicitudes del día codificadas por color (Verde = En Tiempo, Amarillo = En Riesgo, Rojo = Demorado/Sin Médico).
*   **Hito 2.2 - Manual Reassignment:** Flujo que permite al Coordinador desvincular a un médico de un caso y asignarlo forzosamente a otro desde el Dashboard.
*   **Hito 2.3 - Cancellation & Void Flow:** Si Operaciones cancela el servicio, se debe liberar inmediatamente (Void) la retención en la tarjeta de crédito del paciente, con su respectivo correo transaccional para evitar fricción legal.

**Criterio de Éxito del Mes 2:** Un Coordinador puede tomar una solicitud varada y reasignarla manualmente a un nuevo médico sin corromper el estado de la base de datos ni duplicar cobros.

---

## Fase 3: Trust & Compliance Engineering (Mes 3)
**Objetivo del Ciclo:** Evitar demandas y calmar la ansiedad característica del sector salud.

*   **Hito 3.1 - Legal Checkpoints:** Integración obligatoria de firmas de Términos y Condiciones, Políticas de Datos (Habeas Data) y Consentimiento Informado Clínico en el flujo de solicitud.
*   **Hito 3.2 - Patient Tracking & ETA (Polling):** Implementación técnica de la vista del mapa (PS-001) donde el paciente puede ver al médico acercarse. Se ejecutará mediante *Short Polling* resiliente, sin sobre-ingeniería de WebSockets para esta etapa.
*   **Hito 3.3 - Signed PDF Generation:** Generador robusto que transforme las notas SOAP del médico en un documento PDF legal, bloqueado, encriptado y con sellado de tiempo de auditoría.

**Criterio de Éxito del Mes 3:** Legal avala el flujo. El PDF resultante cumple todos los requisitos de Minsalud para ser presentado en cualquier farmacia.

---

## Fase 4: Dry-Run y Pruebas en Terreno (Mes 4)
**Objetivo del Ciclo:** Estresar la logística en el mundo real (Fuera del entorno local o Wi-Fi).

*   **Hito 4.1 - Simulacros Urbanos:** 20 servicios ejecutados por médicos reales conduciendo a domicilios de "pacientes amigos". Esto revelará problemas de pérdida de señal 4G, fallas en la geolocalización de Google Maps en áreas cerradas o tiempos muertos.
*   **Hito 4.2 - Ajuste de Pricing y Etapas:** Modificación de las promesas de Tiempo Estimado de Llegada (ETA) en la PWA basadas en los datos reales del tráfico de Barranquilla recopilados en el simulacro.
*   **Hito 4.3 - Refinamiento UX (Spinners & Skeletons):** Corrección agresiva de cualquier pantalla blanca, salto visual abrupto o estado vacío que genere desconfianza en el simulacro.

**Criterio de Éxito del Mes 4:** Todas las pruebas completan el ciclo, los pagos pasan y la aplicación no "crashea" al perder señal móvil temporalmente.

---

## Fase 5: Go-Live Público Barranquilla (Mes 5)
**Objetivo del Ciclo:** Apertura controlada de la plataforma para adquisición de pacientes B2C orgánicos y pagados.

*   **Semana 1 - "Soft Launch":** Apertura en zonas geográficas restringidas de alta densidad adquisitiva (ej. Estratos 5 y 6). Publicidad muy segmentada.
*   **Semanas 2 a 4 - Escalabilidad Operativa:** El equipo de Ingeniería asume el rol de Site Reliability Engineering (SRE) / Guardia 24/7. Su único trabajo es estabilizar servidores y aplicar hotfixes a cualquier bug bloqueante que impida el cobro o la atención.

**Criterio de Éxito del Mes 5:** 100 atenciones médicas pagadas por pacientes reales y completadas sin intervención profunda de desarrollo. NPS inicial medido y superior a 80.

---

## Fase 6: Retención y Explotación de Datos (Mes 6)
**Objetivo del Ciclo:** Entender qué pasó en el Mes 5 y construir funciones que incentiven a los pacientes a usar VitaHome por segunda vez.

*   **Hito 6.1 - Encuestas NPS Dinámicas:** Módulo in-app para recolectar feedback del médico de manera amigable (incluido en el Dashboard).
*   **Hito 6.2 - Managerial Analytics:** Construcción de un Dashboard de Inteligencia de Negocios para Dirección: Costo de Adquisición de Clientes (CAC), Lifetime Value (LTV), SLA Logístico (ETA vs Realidad) y Tasa de Éxito Transaccional.
*   **Hito 6.3 - Follow-ups Médicos:** Sistema básico de notificaciones push ("Tu tratamiento termina hoy, ¿cómo sigues?") para cerrar la brecha de atención y motivar reagendamientos preventivos.

**Criterio de Éxito del Mes 6:** Estabilidad operativa comprobada. El equipo Directivo cuenta con tableros de métricas en tiempo real para tomar decisiones financieras (levantamiento de capital Serie Seed / Expansión B2B).
