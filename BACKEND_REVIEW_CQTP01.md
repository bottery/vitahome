# BACKEND REVIEW — CQTP-01 (Clinical Quality & Trust Platform)

**Dictamen:** 🔴 REQUIERE HOTFIX

A continuación el detalle de la auditoría técnica independiente realizada a la implementación Backend del CQTP-01.

## Arquitectura
**Estado: 🟢 APROBADO**
- Cumplimiento estricto del patrón MVC.
- Controladores delgados que delegan eficientemente la lógica de dominio al `CalidadService`. 
- El contrato de datos entre capas coincide con el diseño de la arquitectura.

## SQL
**Estado: 🟢 APROBADO**
- Excelente mitigación del antipatrón *N+1* en el método `getPendientesPorPaciente` mediante el uso de *INNER JOIN* consolidados.
- Todas las consultas están debidamente parametrizadas mediante *Prepared Statements*, mitigando cualquier ataque de inyección SQL.

## Transacciones
**Estado: 🟢 APROBADO**
- El registro de respuestas está envuelto de forma segura en `BEGIN`, `COMMIT` y `ROLLBACK`.
- Extraordinario manejo de concurrencia: El uso de `SELECT ... LIMIT 1 FOR UPDATE` asegura la atomicidad de la lectura/escritura, bloqueando eficazmente cualquier *Race Condition* provocada por doble clic o saturación de red.

## Seguridad
**Estado: 🔴 REQUIERE HOTFIX (CRÍTICO)**
Se detectaron dos brechas de seguridad y consistencia en `EncuestaCalidadController`:

1. **Vulnerabilidad de Autorización Vertical:** A diferencia del resto de los controladores de dominio, el endpoint `responder()` omite la validación del rol del usuario (`rol_id === 1`). Cualquier cuenta autenticada (profesional, coordinador o admin) podría enviar peticiones.
2. **Inconsistencia de Identidad (Aislamiento de Datos Roto):** El controlador obtiene la sesión (`$paciente = Session::getUser()`) e inyecta su clave primaria global (`$paciente['id']` equivalente a `usuario_id`) directamente en `CalidadService->registrarRespuesta()` asumiendo que es el `paciente_id` transaccional. Al ser dos tablas distintas en base de datos (`usuarios` vs `pacientes`), esto provocará falsos negativos (encuesta no encontrada) o la sobreescritura accidental de la encuesta de un tercero si los IDs numéricos cruzan casualmente. Se requiere resolver el `paciente_id` interno antes de consultar la BD.

## Reglas de negocio
**Estado: 🟢 APROBADO**
- Validaciones sólidas en las barreras de negocio: Expiración de 7 días, control de estados inmutables (`pendiente` a `completada`), y rango de calificación (1-5) correctamente sanitizados.

## Performance y Compatibilidad
**Estado: 🟢 APROBADO**
- El código no presenta riesgos bajo carga masiva. Los bloqueos de fila de base de datos son de milisegundos.
- Se garantiza la compatibilidad con el ecosistema y el futuro tablero del paciente.

---

### Conclusión y Siguientes Pasos
Se debe emitir una orden de **Hotfix** prioritaria apuntando exclusivamente a las capas de Autorización y Resolución de Identidad en el controlador. 

**No se autoriza el inicio del Sprint Frontend hasta subsanar el dictamen rojo.**
