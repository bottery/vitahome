# Patrones Conocidos y Reutilizables

Patrones y estructuras oficiales implementadas exitosamente en el proyecto, documentadas para garantizar su reutilización por los agentes IA.

## 1. MVC (Model-View-Controller) Vanilla
Toda lógica de solicitud fluye `Route -> Controller -> Service -> Model -> View`. No se rompe esta cascada.

## 2. Services (Capa de Servicios)
Se ubican en `app/services/`. Se utilizan para agrupar lógica de negocio pesada (ej. `AuthService`, `AtencionService`) impidiendo que el Controlador se sobrecargue.

## 3. Flash Messages
Uso de `SessionHelper::setFlash()` y componente de UI (`components/alert.php`) para enviar feedback al usuario post-redirección (PRG Pattern).

## 4. Transacciones (`try/catch` + PDO)
Patrón estándar para operaciones de Base de Datos que implican escritura en más de una tabla (ej. Registrar Usuario + Paciente). Utiliza `beginTransaction()`, `commit()`, `rollBack()`.

## 5. Auditoría Inmutable
Uso de tablas de log y control de timestamps en la base de datos (campos `created_at`, `updated_at`) que se actualizan automáticamente vía `CURRENT_TIMESTAMP`.

## 6. Repository (Patrón Futuro)
Planificado para desacoplar modelos pesados. Los queries crudos se aislarán en Repositorios.

## 7. PWA (Progressive Web App)
Implementación orientada a Mobile First. Manifest y Service Worker utilizados para caché de recursos estáticos.

## 8. Tarjetas de UI (Cards)
Componente visual estándar (`.card`, `.card-body`) para estructurar la información en Dashboards y listados de pacientes.

## 9. Dashboard Layout
Estructura `Sidebar` (izq) + `Header` (arriba) + `Content` central, utilizado en todas las vistas de roles autenticados.

## 10. Quality Gates
Patrón de proceso: Discovery -> Implementation -> Code -> QA Funcional -> QA Arq -> Certification.
