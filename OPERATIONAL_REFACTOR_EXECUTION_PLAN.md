# OPERATIONAL REFACTOR EXECUTION PLAN

## 13. Estrategia de Migración
Dada la magnitud del cambio estructural que altera el ciclo vital de las atenciones médicas, la estrategia será **Cortar y Reemplazar de forma Aislada (Branching Strategy)**:
- Los refactors se desarrollarán en controladores nuevos o versiones de servicio (`AtencionServiceV2`) si las actuales están profundamente entrelazadas, minimizando conflictos.
- Todo *Feature* de negocio estará anclado puramente en APIs (JSON) antes de conectarse a las Vistas PWA.

## 14. Plan sin Regresiones (Zero-Regression Strategy)
Para garantizar la inmunidad del código base existente:
1. **Sandboxing CQTP:** Al estar el módulo de encuestas ya certificado (Recovery 04), el refactor no tocará ni una sola línea de `CalidadController` ni `CalidadService`. Se cortarán únicamente las llamadas externas que los invoquen.
2. **Micro-Tests de Integración:** Cada fase del orden de implementación será verificada de forma asilada antes de pasar a la siguiente (Ej. Liquidación ciega aislada de Cierre Administrativo).

---

## 18. Orden Exacto de Implementación (Deployment Pipeline)

El equipo de agentes ejecutará el refactor bajo la siguiente secuencia estricta e inmutable:

### Fase 1: Desacoplamiento Radicular (Architectural Cleanup)
1. Purgar del `BIFMService` / `LiquidationService` cualquier parámetro, variable o lógica que multiplique, divida, reste o consulte puntajes del `CQTP` (ICV).
2. Consolidar el cálculo matemático ciego `(Monto = Tarifa Base)`.

### Fase 2: Construcción del Motor de Cierre Clínico
1. Ajustar `AtencionService` para que el guardado de la Historia Clínica dispare síncronamente el evento `LiquidationService->generarLiquidacion()`.
2. Validar que la inserción nazca nativamente en estado `PENDIENTE` en BIFM.

### Fase 3: Construcción del Motor de Cierre Administrativo
1. Desarrollar la lógica en `AdminService->cerrarCasoAdministrativamente(int $atencionId)`.
2. Conectar este servicio para que mutile/actualice el estado de la liquidación BIFM correspondiente de `PENDIENTE` a `APROBADA_PAGO`.
3. Inyectar este trigger en los Controladores del Dashboard de Coordinación.

### Fase 4: Motor de Reasignación Tolerante a Fallos (PAM)
1. Modificar el flujo de cancelación del `ProfesionalController`.
2. Si la acción es "Cancelar/Abandonar", orquestar para que el servicio no muera, sino que su estado se revierta a `Buscando Profesional` y el motor PAM notifique a la flota disponible.

### Fase 5: Motor de Ajustes Propietario (VitaCredits)
1. Crear el controlador exclusivo para el Rol `Propietario` (RBAC estricto).
2. Habilitar la emisión de Notas de Crédito / Débito (Ajustes) asíncronas sobre liquidaciones, respetando la inmutabilidad arquitectónica del Ledger.
