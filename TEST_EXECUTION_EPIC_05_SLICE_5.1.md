# 🛡️ VitaHome QA — Ejecución de Pruebas (Vertical Slice 5.1)

> **Agente:** QA VitaHome (Nivel 3)  
> **Fecha:** 2026-06-23  
> **Vertical Slice:** 5.1 - Agenda del Profesional  
> **Estado de Ejecución:** ❌ **FALLIDO** (Bloqueantes Identificados)

---

## 1. Alcance de las Pruebas

Se ejecutó la certificación funcional sobre el Vertical Slice 5.1, abarcando:
1. Seguridad perimetral y aislamiento de datos.
2. Carga y renderizado de Agenda (Hoy y Próximos).
3. Detalle de cita médica.
4. Accesibilidad (UX).
5. Vulnerabilidades XSS.

## 2. Matriz de Ejecución

### Seguridad y Aislamiento (Acceso a Módulos)
| ID | Descripción de la Prueba | Resultado |
|----|--------------------------|-----------|
| `TC-E05-SEC1` | Impedir acceso al Paciente (HTTP 403 / 302). | ✅ **PASÓ** |
| `TC-E05-SEC2` | Impedir acceso al Coordinador (HTTP 403 / 302). | ✅ **PASÓ** |
| `TC-E05-SEC3` | Impedir ver detalle de cita asignada a otro profesional. | ✅ **PASÓ** |

### Renderizado de Agenda y Detalle
| ID | Descripción de la Prueba | Resultado |
|----|--------------------------|-----------|
| `TC-E05-AGE1` | La Agenda carga solicitudes del día "Hoy" y "Próximos". | ❌ **FALLÓ** |
| `TC-E05-AGE2` | La Agenda NO renderiza solicitudes ajenas. | ✅ **PASÓ** |
| `TC-E05-DET1` | El Detalle carga correctamente el registro (HTTP 200). | ❌ **FALLÓ** |
| `TC-E05-DET2` | El Detalle omite información financiera del paciente. | ✅ **PASÓ** (No renderizado) |

### Seguridad de Vistas y UX
| ID | Descripción de la Prueba | Resultado |
|----|--------------------------|-----------|
| `TC-E05-XSS1` | `View::e()` previene XSS en "Motivo de Consulta". | ❌ **FALLÓ** (Bloqueado por DET1) |
| `TC-E05-UX1` | Las vistas incluyen `aria-label` o semántica accesible. | ❌ **FALLÓ** |

### Regresión
| ID | Descripción de la Prueba | Resultado |
|----|--------------------------|-----------|
| `TC-E05-REG1` | Coordinador mantiene acceso a su Dashboard (HTTP 200). | ✅ **PASÓ** |
| `TC-E05-REG2` | Paciente mantiene acceso a sus solicitudes (HTTP 200). | ✅ **PASÓ** |

---

## 3. Hallazgos (Bugs Encontrados)

1. **BUG-029 (Crítico):** Los métodos `agenda()` y `detalleCita()` en `ProfesionalController` utilizan incorrectamente la sesión. Capturan `$usuarioId = Session::get('user_id')`, lo cual retorna nulo porque la clave correcta es guardada en el array `_auth_user` (`Session::getUser()['id']`). Esto rompe por completo la carga de datos del profesional.
2. **BUG-030 (Media):** Fallos de UX/Accesibilidad en las vistas de profesional, ausencia de semántica ARIA esperada (Afectado indirectamente por el bloqueo de renderizado, requiere revisión junto al Hotfix).

## 4. Conclusión Técnica
El Vertical Slice 5.1 presenta un **defecto crítico de integración con el Core de Sesión** que impide al controlador obtener el ID del usuario. Por tanto, el `ProfesionalService` retorna arreglos vacíos o respuestas `false`, provocando que la Agenda se muestre sin citas o que el Detalle redirija por "Solicitud inválida o sin permisos" (HTTP 302).

**Decisión:** Se requiere un **HOTFIX** inmediato sobre `ProfesionalController`.
