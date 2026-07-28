# MICRO SPRINT J1.4A - QA FINAL CERTIFICATION

## Estado Final
🔴 **J1.4A RECHAZADO**

---

## 1. Objetivo de la Certificación
Certificar exclusivamente la capacidad: "El paciente puede visualizar el monto oficial y el sistema genera una intención de pago", validando la correcta redirección al Checkout, el uso de Row Level Security y la consistencia de las tarifas oficiales.

---

## 2. Resumen de Ejecución
Se ejecutó la batería de pruebas E2E `qa_j14a_test.php`. Aunque el flujo de creación de solicitud genera exitosamente la intención de pago (Estado 4: Pago Pendiente) y la redirección HTTP 302 se emite correctamente, la vista de destino (`/pagos/checkout`) lanza una excepción PHP fatal.

El equipo de Backend violó los principios de encapsulamiento al intentar invocar un método protegido (`queryOne`) desde un ámbito externo (el controlador).

---

## 3. Incidentes Detectados (Showstoppers)

### INCIDENTE 1: HTTP 500 en Checkout por Violación de Ámbito (Scope)
- **Componente:** `CheckoutController::checkout()`
- **Línea:** 40
- **Detalle del Error:** `Call to protected method Core\Model::queryOne() from scope App\Controllers\CheckoutController`
- **Impacto:** Bloquea totalmente el renderizado de la vista de Resumen Económico. El paciente recibe una pantalla de error genérico 500 y no puede proceder con la intención de pago.

---

## 4. Detalle de Casos de Prueba (E2E)

| ID | Descripción | Estado | Observación |
|----|-------------|--------|-------------|
| TC-001 | Crear una solicitud | 🟢 PASÓ | Redirección 302 a `pagos/checkout` con `pago_id` correcta. |
| TC-002 | Checkout (UI Visualización) | 🔴 FALLÓ | HTTP 500 por llamada a método protegido de Base de Datos. |
| TC-003 | Tarifa | 🔴 BLOQUEADO | No se puede validar la renderización del valor en la UI. |
| TC-004 | Dashboard Hero & Alerta | 🟢 PASÓ | Se muestra la alerta "Tienes un pago pendiente" y el Hero en estado "Pago Pendiente". |
| TC-005 | Negative Path (Row Level Security) | 🔴 BLOQUEADO | Dependiente del renderizado de Checkout y query protegido. |
| TC-006 | Smoke Test | 🔴 FALLÓ | Nuevo Fatal Error introducido en el sistema. |

---

## 5. Dictamen del QA Functional Master
El Micro Sprint J1.4A presenta un bloqueo (showstopper) que impide completar el flujo de intención de pago debido a una falla arquitectónica básica en el controlador.

El Micro Sprint J1.4A **SE RECHAZA**. Se requiere que Backend solucione la llamada a base de datos utilizando los métodos públicos apropiados o refactorice hacia un Servicio para el Checkout.
