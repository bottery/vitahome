# CQTP Product Slices

Este documento desglosa la Business Capability "Clinical Quality & Trust Platform (CQTP)" en entregas funcionales independientes y desplegables (Slices).

---

## Slice 1: CQTP-01 — Motor de Encuestas Bidireccionales

* **Nombre oficial:** Motor de Captura de Feedback Bidireccional.
* **Objetivo de negocio:** Habilitar un canal estructurado y obligatorio para que pacientes y profesionales evalúen mutuamente la atención recibida.
* **Actor principal:** Paciente y Profesional.
* **Dependencias:** Finalización de Atención Médica (Core Clínico).
* **Valor para el paciente:** Capacidad de alzar la voz, sentirse escuchado y asegurar que su experiencia impacte a la plataforma.
* **Valor para VitaHome:** Recolección de la materia prima (Data Cualitativa/Cuantitativa) para medir la salud del ecosistema.
* **Riesgos:** Abandono del paciente antes de calificar, o encuestas demasiado largas que generen fricción.
* **Prioridad:** Crítica (Fase 1).
* **Criterios de aceptación funcional:**
  - El sistema exige al paciente calificar al profesional tras finalizar el servicio.
  - El sistema exige al profesional calificar las condiciones del paciente.
  - Calificación estructurada de 1 a 5 estrellas con tags de retroalimentación.
* **Capacidad desbloqueada:** Generación de Data Operativa de Calidad.

---

## Slice 2: CQTP-02 — Algoritmo de Cálculo ICV (Índice de Confianza)

* **Nombre oficial:** Motor de Cálculo Meritocrático ICV.
* **Objetivo de negocio:** Procesar las encuestas para calcular y actualizar dinámicamente la calificación global de confianza de pacientes y profesionales.
* **Actor principal:** Sistema (Motor Algorítmico).
* **Dependencias:** CQTP-01.
* **Valor para el paciente:** Garantía de que solo profesionales con altos estándares (Alto ICV) permanecerán en la red activa.
* **Valor para VitaHome:** Sistematización del control de calidad. Detección algorítmica de malos actores sin requerir auditoría manual constante.
* **Riesgos:** Fórmulas matemáticas mal ponderadas que castiguen injustamente a excelentes profesionales por un solo paciente conflictivo.
* **Prioridad:** Crítica (Fase 1).
* **Criterios de aceptación funcional:**
  - El ICV se recalcula automáticamente en background tras cada encuesta.
  - Se previenen calificaciones fraudulentas o duplicadas por el mismo servicio.
* **Capacidad desbloqueada:** Métrica estandarizada de confianza (El "Credit Score" de VitaHome).

---

## Slice 3: CQTP-03 — Tableros de Reputación Operativa

* **Nombre oficial:** Consolas de Reputación y Calidad.
* **Objetivo de negocio:** Exponer la data cualitativa y el ICV a los Coordinadores Médicos para la toma de decisiones, y a los Profesionales para su retroalimentación.
* **Actor principal:** Coordinador y Profesional.
* **Dependencias:** CQTP-02.
* **Valor para el paciente:** Mejor asignación a futuro (el coordinador descarta profesionales con quejas recurrentes).
* **Valor para VitaHome:** El Coordinador cuenta con una radiografía en tiempo real del comportamiento de su plantilla.
* **Riesgos:** Desmotivación del profesional si la retroalimentación cualitativa negativa se expone agresivamente.
* **Prioridad:** Alta (Fase 2).
* **Criterios de aceptación funcional:**
  - El Profesional ve su ICV actual en su Dashboard.
  - El Coordinador ve un ranking global de profesionales y alertas de ICV en caída libre.
* **Capacidad desbloqueada:** Toma de decisiones informada por métricas de calidad.

---

## Slice 4: CQTP-04 — Motor Automático de Consecuencias (Penalidades/Premios)

* **Nombre oficial:** Reglas Automáticas de Fidelización y Suspensión.
* **Objetivo de negocio:** Aplicar políticas operativas sin intervención humana directa (ej. bloquear a un médico cuyo ICV caiga bajo cierto umbral).
* **Actor principal:** Sistema.
* **Dependencias:** CQTP-02.
* **Valor para el paciente:** Protección inmediata contra profesionales riesgosos.
* **Valor para VitaHome:** Escalabilidad infinita de la moderación y reducción de carga operativa del Coordinador.
* **Riesgos:** Suspensiones por falsos positivos que reduzcan la oferta médica de forma abrupta.
* **Prioridad:** Media (Fase 3).
* **Criterios de aceptación funcional:**
  - Bloqueo de cuenta si ICV < 3.0.
  - Generación de insignias ("Top Doctor") si ICV > 4.8.
* **Capacidad desbloqueada:** Ecosistema auto-regulado.
