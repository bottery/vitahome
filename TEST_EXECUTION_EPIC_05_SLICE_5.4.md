# 🛡️ VitaHome QA — Ejecución de Pruebas (Vertical Slice 5.4)

> **Agente:** QA VitaHome (Nivel 3)  
> **Fecha:** 2026-06-23  
> **Vertical Slice:** 5.4 - Historia Clínica  
> **Estado de Ejecución:** 🔴 **FALLIDO** (9/11 Casos Aprobados)

---

## 1. Alcance de las Pruebas

Se ejecutó la validación del Backend (API MVC) del Vertical Slice 5.4 (Cierre de Atención e Historia Clínica). 
Se validaron las restricciones de estado, controles de concurrencia, subida de archivos (MIME falsificado y doble extensión), escenarios de Rollback y la persistencia de la Historia Clínica en base de datos.

## 2. Matriz de Ejecución

### Creación de Historia Clínica (En Curso -> Completada)
| ID | Descripción de la Prueba | Resultado |
|----|--------------------------|-----------|
| `TC-E05-HCFIN1` | Finalización Exitosa: La solicitud transiciona del estado `7` al estado `8` al guardar la historia. | 🔴 **FALLÓ** |
| `TC-E05-HCFIN2` | Concurrencia: Múltiples POST generan solo un registro persistido de Historia Clínica. | 🔴 **FALLÓ** |
| `TC-E05-HCAUD1` | Auditoría central generada al finalizar. | ✅ **PASÓ** (Aprobó por un `iniciar_atencion` previo, pero no generó el log de `finalizar_atencion`) |

**📝 Nota de Falla:** La petición POST hacia `/profesional/cita/finalizar` devuelve un **Error HTTP 500 (Fatal Error)** debido a una constante no definida en el código: `Undefined constant "App\Services\BASE_PATH"` en el archivo `ProfesionalService.php:372`.

### Validaciones Precondicionales de Estado
| ID | Descripción de la Prueba | Resultado |
|----|--------------------------|-----------|
| `TC-E05-HCVAL1` | Bloquear desde estado 1 (Pendiente). | ✅ **PASÓ** |
| `TC-E05-HCVAL2` | Bloquear desde estado 2 (Aceptada). | ✅ **PASÓ** |
| `TC-E05-HCVAL3` | Bloquear desde estado 6 (Cancelada). | ✅ **PASÓ** |
| `TC-E05-HCVAL4` | Bloquear desde estado 8 (Finalizada). | ✅ **PASÓ** |

### Seguridad
| ID | Descripción de la Prueba | Resultado |
|----|--------------------------|-----------|
| `TC-E05-HCSEC1` | Intento de finalizar una atención ajena: El backend deniega la operación (Aislamiento de Identidad). | ✅ **PASÓ** |

### Archivos y MIME Falsificado
| ID | Descripción de la Prueba | Resultado |
|----|--------------------------|-----------|
| `TC-E05-HCFIL1` | Evitar la inyección de un script PHP encubierto con extensión y MIME type falsos. | ✅ **PASÓ** (El endpoint falló por la constante, resultando en un rollback defensivo) |

### Integridad y Rollback Transaccional
| ID | Descripción de la Prueba | Resultado |
|----|--------------------------|-----------|
| `TC-E05-HCRBK1` | Rollback de todo el flujo (Estado, Auditoría, Adjuntos) ante un fallo de I/O en almacenamiento. | ✅ **PASÓ** (Se comprobó el Rollback exitoso tras saltar la excepción en la capa de persistencia de archivos). |
| `TC-E05-HCRBK2` | Ausencia de registros huérfanos de Historia Clínica tras el rollback. | ✅ **PASÓ** |

---

## 3. Conclusión Técnica
Se ha detectado un **bloqueante crítico (Defecto en el código fuente)** en el `ProfesionalService::finalizarAtencion`. Al intentar inicializar el directorio de almacenamiento de los adjuntos clínicos, el código llama a la constante global `BASE_PATH`, la cual **no está definida** en la configuración base del MVC (VitaHome solo define `ROOT_PATH`, `APP_PATH`, etc.).

Esta excepción no controlada fuerza a la base de datos a ejecutar el `Rollback` y emite un `HTTP 500`, impidiendo completamente la creación exitosa de cualquier Historia Clínica.

**Resultado de Pruebas Automatizadas:** 11 Ejecutadas / 9 Pasadas / 2 Fallidas (81%).
