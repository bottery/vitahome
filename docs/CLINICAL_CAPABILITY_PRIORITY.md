# CLINICAL CAPABILITY PRIORITY

Orden jerárquico de desarrollo basado exclusivamente en la preservación de la vida, la reducción de iatrogenia (daño médico prevenible) y el cumplimiento normativo. No se consideran factores de rentabilidad (CFO) ni de reducción de tiempo administrativo (COO).

## PRIORIDAD 1 (Riesgo de Mortalidad e Iatrogenia Severa)
1. **`C-CLI-010` Triage Clínico Automático (Clasificación de Riesgo)**
   - **Justificación:** Previene que pacientes con condiciones tiempo-dependientes (IAM, ACV, dificultad respiratoria severa) usen VitaHome en lugar de llamar a una ambulancia. Protege la vida directamente.
2. **`C-CLI-011` Vademécum y Alertas de Alergias / Interacciones**
   - **Justificación:** El error de medicación es la principal causa de eventos adversos ambulatorios. Forzar la verificación contra alergias documentadas del paciente detiene prescripciones fatales (ej. Shock anafiláctico por Penicilina).

## PRIORIDAD 2 (Riesgo de Omisión de Auxilio y Legal)
3. **`C-PRO-010` Protocolo SOS Clínico para No-Shows**
   - **Justificación:** Si un paciente solicitó atención urgente, la falta de respuesta en domicilio debe disparar un protocolo médico-legal para descartar incapacidad súbita, protegiendo a la empresa de acusaciones de omisión de auxilio.
4. **`C-CLI-013` Sincronización Ininterrumpida de HC**
   - **Justificación:** La pérdida de datos clínicos por fallas en el `localStorage` destruye la validez legal del acto médico y expone al profesional a mala praxis por falta de evidencia de su examen físico.

## PRIORIDAD 3 (Calidad Asistencial y Continuidad)
5. **`C-CLI-012` Línea de Vida (Handover y Evolución Longitudinal)**
   - **Justificación:** Transforma a VitaHome de una plataforma de "urgencias aisladas" a una verdadera herramienta de cuidado integral. Permite al médico de hoy leer qué formuló el médico de ayer, previniendo sobredosificaciones o diagnósticos contradictorios.
