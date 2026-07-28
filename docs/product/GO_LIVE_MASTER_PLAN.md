# GO-LIVE MASTER PLAN

**Versión:** 1.0 (Oficial)
**Estado:** Aprobado para Ejecución
**Rol Responsable:** Product Manager Master

Este documento rector unifica y gobierna toda la ejecución estratégica, operativa y técnica hasta la apertura oficial de operaciones comerciales de VitaHome. 

---

## 1. Estado Ejecutivo del Proyecto

VitaHome se encuentra en un **75% de avance hacia el Minimum Viable Transaction**. 

La **AI Factory v2.0 ha sido congelada** y la Arquitectura Backend Core (MVC propietario, Bases de Datos, APIs, Políticas de Auditoría y Seguridad) se encuentra certificada y lista. 

A partir de este hito, el desafío es **100% de Producto y Operaciones**. El objetivo se reorienta de la construcción de infraestructura tecnológica hacia la construcción de interfaces de usuario B2C transaccionales (Paciente, Coordinador, Médico) y el flujo financiero. Se declara una **moratoria total** sobre nueva experimentación técnica y de IA; cada iniciativa a partir de hoy debe tener impacto directo y comprobable en facturar exitosamente el primer servicio médico.

---

## 2. Capacidades Necesarias para el Go-Live (MVP Operativo)

Estas capacidades son innegociables (Blockers). Sin ellas, VitaHome no puede atender pacientes de forma segura y legal.

1.  **Triage Clínico y Captura B2C:** PWA del Paciente para validar la zona, ingresar síntomas de forma guiada y crear la solicitud de asistencia.
2.  **Motor de Retención de Pagos:** Pasarela de pagos (tokenización) con capacidad de realizar Hold preventivo de los fondos antes de despachar al médico.
3.  **Operations Dispatch Hub:** Consola web centralizada para que Coordinación Médica (humana) valide el triage, asigne médicos o intervenga casos anómalos en tiempo real.
4.  **Ejecución Médica Segura:** App PWA del Profesional con capacidad para recibir solicitudes, activar el GPS en ruta, y notificar llegadas y fin de consultas.
5.  **Cierre Clínico (Compliance):** Interfaz para el profesional que permita redactar la Historia Clínica de la visita (SOAP), generar receta en formato PDF seguro, aplicarle firma simple y entregarla automáticamente en el Dashboard del paciente.

---

## 3. Capacidades Post-MVP (Aplazadas)

Funcionalidades de alto valor que **NO** bloquean el lanzamiento y se construirán post-estabilización operativa:

1.  **Integraciones B2B Seguros / EPS:** Exigiría meses de auditorías legacy. El MVP operará modelo privado Out-of-Pocket.
2.  **Tarificación Dinámica Algorítmica:** El lanzamiento usará precios fijos por zonas para asegurar predictibilidad.
3.  **Asignación de Doctores 100% IA:** El algoritmo operará como soporte, pero la decisión final la orquesta o supervisa el Coordinador Clínico en la Consola.
4.  **Toma de Laboratorios Domiciliarios:** Involucra logística de cadena de frío externa.
5.  **Expedientes Clínicos Longitudinales Complejos:** La fase 1 se concentrará en Episodios Agudos aislados.

---

## 4. Cronograma de Ejecución por Fases (Próximos 6 Meses)

| Mes | Hito Principal | Foco Estratégico de Ejecución |
| :--- | :--- | :--- |
| **Mes 1** | **Minimum Viable Transaction** | Creación exclusiva de Frontends B2C transaccionales. PWA Paciente, PWA Médico, y validación de cobro base. |
| **Mes 2** | **Operations Override** | Construcción del Dispatch Hub. La meta es darle al negocio un "freno manual" si los algoritmos automáticos fallan en producción. |
| **Mes 3** | **Trust & Compliance** | Blindaje legal (Habeas Data, Términos y Condiciones obligatorios), generación estable del PDF de receta, y sistema de ETA por Polling para calmar ansiedad del paciente. |
| **Mes 4** | **Dry-Run (Piloto Urbano)** | Cero código nuevo. Simulacro logístico en la calle con médicos reales e invitados (Friends & Family) probando la red 4G y ETAs en mundo real. |
| **Mes 5** | **Soft Launch Barranquilla** | Apertura comercial en estratos 5 y 6. Ingeniería asume rol SRE (Mantenimiento y Estabilidad 24/7). Adquisición de primeros usuarios. |
| **Mes 6** | **Analytics & Retención** | Desarrollo de inteligencia sobre la data (CAC, LTV, Tiempos Logísticos reales) e implementación del circuito NPS automatizado final. |

---

## 5. Dependencias Críticas (Bloqueantes)

1.  **Activación de Pasarela de Pago:** Aprobación comercial/bancaria para operar cobros con la API de procesamiento (Necesario para Mes 1).
2.  **On-boarding de Profesionales (Base de Oferta):** Antes del Mes 4 (Piloto), el equipo Médico-Operativo debe tener reclutados, entrenados legalmente y con credenciales a los médicos pioneros.
3.  **Aval Legal de Contratos:** Términos de Uso, Política de Datos y texto del Consentimiento Informado redactados y aprobados por la asesoría jurídica (Necesario para Mes 3).

---

## 6. Riesgos Priorizados y Acciones de Mitigación

| Riesgo | Nivel | Acción de Mitigación Inmediata |
| :--- | :--- | :--- |
| **Legal / Mala Praxis** | 🔴 **Crítico** | Verificación estricta de certificaciones médicas al alta. Disclaimer rígido de "Emergencia 911" previo a iniciar Triage (No se atienden infartos). |
| **Fraude Financiero / Contracargos** | 🔴 **Crítico** | Retención (Hold) obligatoria. El médico no ve la asignación si el saldo del paciente es rechazado por el banco. |
| **Oferta Logística Rota (Médico no acepta)** | 🟡 **Alto** | Soporte humano absoluto vía *Operations Hub*. Coordinador llama manualmente a la flota si los algoritmos de notificación no traccionan. Subsidio temporal al médico (garantía de pago por turno). |
| **Fallas Técnicas Móviles (GPS Inactivo)** | 🟡 **Medio** | Diseño de UI resiliente a mala señal celular. Fallback a WhatsApp oficial o llamada si la conexión de sockets en el celular del doctor falla. |

---

## 7. Indicadores de Preparación (Readiness KPIs)

VitaHome estará mecánicamente listo cuando se verifiquen estos umbrales en el entorno Staging / Pre-producción:
*   **Transacciones B2C:** 100 simulaciones de pago extremo a extremo exitosas, desde Hold hasta Captura/Void final.
*   **Performance (SLA Legal):** Generación de Receta Electrónica en PDF procesada en < 3 segundos post-cierre del médico.
*   **Performance (SLA UX):** Finalización del flujo de Triage e Ingreso (del síntoma a la captura de tarjeta) en menos de 2 minutos (Time To First Action óptimo).

---

## 8. Checklist Definitivo para Abrir Operaciones

- [ ] Arquitectura Backend y Core (Autenticación, BDD, APIs) Certificada (Cumplido ✔️).
- [ ] PWA Paciente transaccional y validada operativamente.
- [ ] PWA Profesional transaccional (acepta casos, redacta recetas y marca hitos GPS).
- [ ] Consola de Operaciones de Despacho desplegada en Producción.
- [ ] Integración final de Pasarela de Pagos (Paso de Test a Live Mode).
- [ ] Textos Legales, Términos y Condiciones publicados e integrados al flujo de firma digital.
- [ ] Simulacros Urbanos (Dry-Run del Mes 4) aprobados al 100% (Sin pérdidas de datos críticos en escenarios de baja cobertura 4G).
- [ ] Contingente de Médicos debidamente contratados y habilitados en el sistema de gestión.
- [ ] Configuración del equipo de soporte (Coordinador y Developer de Guardia 24/7).

---

## 9. Definición Explícita del "Primer Paciente Real"

El **"Primer Paciente Real"** es el Hito Cero del negocio. Se define estrictamente como el usuario que:
1.  **No** pertenece al círculo de fundadores, desarrolladores o empleados internos (no es "Friends & Family").
2.  Experimenta de manera genuina una afección médica domiciliaria de baja complejidad.
3.  Descubre el servicio, ingresa a la plataforma y utiliza un método de pago personal vinculante.
4.  El sistema asigna exitosamente al médico, quien llega dentro de la franja horaria prometida.
5.  El paciente recibe su atención de calidad, y obtiene en su teléfono móvil el diagnóstico digital firmado.
6.  VitaHome captura real y legalmente el dinero de esa transacción.

---

## 10. Criterios para Declarar a VitaHome "Listo para Operar en Barranquilla"

La orden ejecutiva de abrir las puertas digitales al público se dará única y exclusivamente cuando converjan estas tres dimensiones:

1.  **Condición Tecnológica:** El 100% de los elementos obligatorios del *Checklist Definitivo* (Sección 8) están desplegados en producción y no existen Bugs de Prioridad P0/P1 relacionados con bases de datos o pasarelas de pago.
2.  **Condición Comercial y Financiera:** La entidad corporativa de VitaHome está habilitada por los entes tributarios locales (DIAN) para recaudar, facturar y dispersar el dinero a los profesionales médicos en pleno cumplimiento de la ley.
3.  **Condición Logístico/Operativa:** El "Operations Hub" tiene a un Coordinador capacitado con guardia asignada, y el anillo geográfico de Barranquilla (Zonas Soft-Launch) cuenta con la densidad validada de médicos activos listos para arrancar.

**Si alguno de estos criterios no se cumple, el lanzamiento se posterga.** No se sacrificará la promesa de fricción cero, seguridad clínica ni viabilidad de pago por acelerar el cronograma.

---
*Fin del Master Plan Operativo.*
