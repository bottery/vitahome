# OPERATIONAL REFACTOR IMPACT ANALYSIS

## 1. Componentes Afectados
El cambio de paradigma de negocio impacta 4 capas estructurales:
- **Capa UI:** Dashboards de Coordinación (Creación), Paciente (Desacople) y Profesional (Flujo HC).
- **Capa Controladores:** Enrutamiento de cierres asíncronos.
- **Capa Lógica (Services):** Extracción de reglas de calidad del motor BIFM.
- **Capa RBAC (Roles):** Exclusividad del rol Propietario para Ajustes Financieros.

## 2. Controladores Afectados
- `ProfesionalController` (o `HistoriaClinicaController`): Debe concentrarse en capturar datos médicos puros.
- `AdminController` / `OperacionesController`: Debe absorber la nueva responsabilidad del "Cierre Administrativo".
- `CitaController` / `PAMController`: Debe gestionar el flujo de reasignación ante cancelación de profesionales.

## 3. Servicios Afectados
- `AtencionService`: Pasa a ser el orquestador maestro (Saga Pattern). Invoca `LiquidationService` tras confirmar el almacenamiento de la HC.
- `AdminService`: Obtiene el nuevo método `ejecutarCierreAdministrativo($atencionId)` para liberar la traba sobre el pago.
- `BIFMService`: Eliminación de condicionales de calidad. Adición de `VitaCreditsService` (Ajustes propietario).

## 4. Vistas Afectadas
- `admin/dashboard`: Nueva bandeja "Pendientes de Cierre Administrativo".
- `profesional/atencion`: Simplificación visual; el botón "Finalizar" ya no requiere avales del paciente.

## 5. Estados Afectados
- **Estados de Atención (Core):** `Creada` -> `Asignada` -> `En Curso` -> `Finalizada_Clinica` -> `Cierre_Administrativo`.
- **Estados Liquidación (BIFM):** `Pendiente` (Bloqueada) -> `Aprobada_Por_Admin` (Liberada) -> `Pagada`.

## 12. Matriz de Riesgos
| Riesgo | Probabilidad | Impacto | Mitigación |
| :--- | :---: | :---: | :--- |
| **Cuello de Botella Operativo:** Los cierres administrativos rezagados por Coordinación estancarán los pagos masivos a profesionales. | Alta | Alto | Implementar SLAs y alertas visuales rojas en el Dashboard Admin si un Cierre lleva >24h. |
| **Inconsistencia Distribuida:** Si el Cierre Clínico tiene éxito pero BIFM falla arrojando Excepción, el médico cree que cobrará pero el sistema no generó la deuda. | Media | Crítico | Envolver el Cierre Clínico y Financiero en una sola transacción PDO (ACID) o usar colas con Dead-Letter. |

## 15. Casos QA que deben Modificarse
El equipo de QA debe destruir las pruebas anteriores y redactar nuevos *Test Cases*:
- `QA-E2E-PAGO-01`: El flujo E2E ahora incluye obligatoriamente a Coordinación (Actor 3). QA debe hacer clic en "Cierre Administrativo" para que la liquidación aparezca como pagable.
- `QA-E2E-CALIDAD-01`: Se debe validar matemáticamente que calificar al profesional con "1 Estrella" retorna una liquidación del 100% (Demostrando el desacople total de dominios).
- `QA-E2E-REASIGNACION`: Simular abandono de médico y comprobar que el estado de atención retrocede a `Buscando` en lugar de fallar el servicio.
