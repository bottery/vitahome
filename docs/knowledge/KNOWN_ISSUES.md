# Problemas Estructurales Conocidos

Registro de problemas a nivel arquitectónico u operativo (no bugs de código funcional).

## 1. Duplicidad Backend
- **Descripción**: La división entre Backend Senior (Core) y Backend App genera fricción si un feature cruza ambos límites.
- **Impacto**: Latencia en el ciclo de desarrollo por rebote de tareas.
- **Prioridad**: Alta.
- **Plan futuro**: Fusión controlada o permisos excepcionales para el Backend App.

## 2. Cuello de Botella CTO
- **Descripción**: Toda aprobación y enrutamiento pasa por el Humano.
- **Impacto**: Parálisis si el CTO no interviene.
- **Prioridad**: Crítica.
- **Plan futuro**: El PMO debe ganar autonomía para iniciar Sprints pre-autorizados.

## 3. Overhead Documental
- **Descripción**: Mantener el PMO, Walkthroughs, QA Reports e Implementation Plans cuesta gran cantidad de tokens de memoria IA.
- **Impacto**: Consumo ineficiente del contexto del LLM.
- **Prioridad**: Alta.
- **Plan futuro**: Aplicar reglas estrictas descritas en `AI_CONTEXT_LOADING.md`.

## 4. Dependencias entre Agentes
- **Descripción**: QA Funcional depende de Backend y Frontend 100% terminados para probar.
- **Impacto**: Bloqueos en cadena.
- **Prioridad**: Media.
- **Plan futuro**: Generar Mocking de interfaces tempranas para adelantar casos de prueba.

## 5. Limitaciones del MVP
- **Descripción**: Arquitectura Vanilla sin frameworks pesados dificulta añadir ciertas funcionalidades asíncronas modernas.
- **Impacto**: Limitaciones técnicas de escalabilidad extrema a largo plazo.
- **Prioridad**: Baja (Asumido por diseño).
- **Plan futuro**: Evaluar migración de framework en la Versión 2.0.
