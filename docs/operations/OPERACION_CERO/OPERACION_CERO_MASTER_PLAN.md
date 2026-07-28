# Operación Cero — Master Plan

**Documento:** OPERACION_CERO_MASTER_PLAN.md  
**Rol Responsable:** PMO Master  
**Estado:** 🟢 Oficial (CTO Approved)  

La **Operación Cero** es el simulacro de certificación final (Go-Live) del MVP de VitaHome. Este documento rige el escenario de pruebas maestro (Happy Path integral) que debe ejecutarse de punta a punta, sin fallas, para certificar que la compañía está lista para operar en producción.

---

## 1. Perfiles Ficticios (Maestros de Datos)

### El Paciente (Test User)
- **Nombre:** Carlos Mendoza
- **Edad:** 45 años
- **Ciudad:** Bogotá, D.C.
- **Especialidad solicitada:** Medicina General
- **Dirección:** Calle Falsa 123, Apto 401
- **Método de pago:** Transferencia Bancaria (Comprobante Simulado)

### El Profesional (Test User)
- **Nombre:** Dra. Ana Rojas
- **Especialidad:** Medicina General
- **Tarifa Base al Paciente:** $100,000 COP
- **Honorario (Take-Rate 20%):** $80,000 COP
- **Disponibilidad:** Activa (En Turno) y geolocalizada a 5km del paciente.

### El Coordinador (Operador)
- **Acciones esperadas:** Auditar el comprobante de pago, realizar el match manual apoyado en MCAI, monitorear la correcta ejecución de los SLAs, verificar la correcta liquidación en BIFM y emitir el cierre administrativo final.

---

## 2. Flujo Completo E2E (El Ciclo Vital)

### Paso 1: Registro
- **Actor:** Paciente.
- **Acción:** Crea una cuenta en la plataforma PWA.
- **Resultado/Evidencia:** Usuario creado y sesión iniciada.
- **Riesgo/Criterio:** Falla de envío de SMS/Email. Criterio: Login exitoso.

### Paso 2: Solicitud
- **Actor:** Paciente.
- **Acción:** Selecciona Medicina General, describe síntomas leves y confirma dirección.
- **Resultado/Evidencia:** Solicitud pasa a estado `Solicitado`.
- **Riesgo/Criterio:** Fallo GPS. Criterio: Solicitud creada en BD.

### Paso 3: Pago
- **Actor:** Paciente.
- **Acción:** Adjunta comprobante de transferencia por $100,000 COP.
- **Resultado/Evidencia:** Estado cambia a `Validando Pago`. Archivo guardado.
- **Riesgo/Criterio:** Fallo en la subida del archivo.

### Paso 4: Validación
- **Actor:** Coordinador.
- **Acción:** Revisa y aprueba el comprobante.
- **Resultado/Evidencia:** Estado cambia a `Asignando`.
- **Riesgo/Criterio:** Botón de validación no cambia el estado.

### Paso 5: Asignación
- **Actor:** Coordinador.
- **Acción:** Asigna la solicitud a la Dra. Ana Rojas.
- **Resultado/Evidencia:** Estado cambia a `Asignado`. Push Notification enviada a la médica.
- **Riesgo/Criterio:** Error al asignar o médico no recibe notificación.

### Paso 6: Aceptación
- **Actor:** Profesional.
- **Acción:** Presiona "Aceptar Servicio".
- **Resultado/Evidencia:** SLA de viaje inicia.
- **Riesgo/Criterio:** Expiración errónea del SLA.

### Paso 7: Desplazamiento
- **Actor:** Profesional.
- **Acción:** Reporta "En Camino" y luego "Llegada al Domicilio".
- **Resultado/Evidencia:** Estados `En Camino` y `En Sitio`. Coordenadas registradas.
- **Riesgo/Criterio:** Geocerca bloquea falsamente al profesional.

### Paso 8: Atención
- **Actor:** Profesional.
- **Acción:** Inicia consulta médica (Botón "Iniciar Atención").
- **Resultado/Evidencia:** Estado `En Atención`. Cronómetro de atención inicia.
- **Riesgo/Criterio:** Pérdida de conectividad trunca el cambio de estado.

### Paso 9: Historia Clínica
- **Actor:** Profesional.
- **Acción:** Llena diagnóstico, recomendaciones, firma y guarda la HC.
- **Resultado/Evidencia:** Documento PDF generado y anclado a la solicitud. Cierre Clínico ejecutado.
- **Riesgo/Criterio:** HC no se asocia al paciente correcto o la firma falla.

### Paso 10: Generación Automática de Liquidación (BIFM)
- **Actor:** Sistema.
- **Acción:** Motor BIFM procesa el cierre clínico.
- **Resultado/Evidencia:** BIFM detecta Tarifa ($100k) y Comisión (20%). Genera deuda de $80k a favor del médico.
- **Riesgo/Criterio:** Matemáticas fallidas (sobrepagos).

### Paso 11: Ledger
- **Actor:** Sistema (BD).
- **Acción:** Inscribe transacción inmutable doble partida.
- **Resultado/Evidencia:** Asiento contable: Crédito a favor de Profesional.
- **Riesgo/Criterio:** Desbalance contable.

### Paso 12: Encuesta (CQTP)
- **Actor:** Paciente.
- **Acción:** Califica con 5 estrellas a la doctora.
- **Resultado/Evidencia:** ICV del profesional sube o se mantiene. Cierre de Calidad superado.
- **Riesgo/Criterio:** La encuesta no impacta el modelo de datos.

### Paso 13: Estado "Listo para Cierre"
- **Actor:** Sistema.
- **Acción:** Verifica HC (Sí), Ledger (Sí), Encuesta (Sí).
- **Resultado/Evidencia:** Caso habilitado en bandeja del Coordinador como `Pendiente de Cierre`.
- **Riesgo/Criterio:** Los "Gates" fallan falsamente bloqueando el cierre.

### Paso 14: Cierre Administrativo
- **Actor:** Coordinador.
- **Acción:** Ejecuta el archivo del caso.
- **Resultado/Evidencia:** La solicitud desaparece de las pantallas operativas activas.
- **Riesgo/Criterio:** El Coordinador no puede realizar la acción.

### Paso 15: Archivado
- **Actor:** Sistema.
- **Acción:** Marca inmutabilidad.
- **Resultado/Evidencia:** Estado `Cerrado Definitivo`. Nadie puede alterar la información.
- **Riesgo/Criterio:** Falla de seguridad (IDOR) permite edición posterior.
