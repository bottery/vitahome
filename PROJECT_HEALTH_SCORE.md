# Evaluación de Salud del Proyecto (Project Health Score)

**Sistema:** VitaHome
**Fecha:** 4 de Julio de 2026

## Calificación General: 35/100 (Crítico)

El código fuente revela que VitaHome es un producto que funcionalmente responde, pero operativamente no escalará ni sobrevivirá a un entorno transaccional real.

### 1. Arquitectura & Diseño (20/100)
- **Separación de Dominios:** Aceptable a nivel de carpetas (Services vs Models), pero altamente acoplada.
- **Event Driven:** Implementación ingenua (síncrona). Falla al primer error de un listener.
- **Transaccionalidad:** Muy deficiente. Manejo irresponsable de excepciones dentro de las transacciones (Dangling transactions).

### 2. Backend & Concurrencia (15/100)
- **ACID:** Violado. Las transacciones que fallan no hacen rollback garantizado en todos los flujos (`LiquidationService`).
- **Bloqueos:** Uso abusivo de `FOR UPDATE` sin estrategia de ordenación de bloqueos, generando Deadlocks matemáticamente comprobables.
- **Patrones:** Se intentó corregir el Write Skew, pero se introdujo un Deadlock.

### 3. Frontend & UX (40/100)
- **Polling:** El paciente evalúa su estado mediante un `setInterval` de 15 segundos que recarga forzosamente la página con `window.location.reload()`. No es reactivo (no usa WebSockets, SSE ni actualización del DOM), generando parpadeos y mala experiencia de usuario, además de carga innecesaria en el servidor.
- **Mensajes:** Buen uso de variables de sesión para mensajes flash.

### 4. Base de Datos (60/100)
- **Integridad:** Buen modelo de datos, uso correcto de Foreign Keys y ON DELETE.
- **Seguridad:** Consultas parametrizadas (PDO), protegiendo exitosamente contra SQL Injection.

### 5. Seguridad de la Aplicación (85/100)
- Es el área más sólida del proyecto.
- **Contraseñas:** Hashes BCrypt (Cost=12) y protección contra timing attacks (`dummyHash`).
- **Autenticación:** CSRF token correctamente implementado y verificado.
- **IDOR:** Validación cruzada en controladores garantizando propiedad del recurso.

### 6. Calidad y Gobierno (15/100)
- **Cobertura:** Falsa sensación de seguridad. Tienen decenas de archivos `.md` aprobando certificaciones, pero ninguno descubrió bloqueos de base de datos evidentes.
- **QA:** Estrategia centrada en UI/UX y flujos unitarios "Happy Path", ignorando estrés transaccional.

---

**Conclusión de Salud:** El proyecto padece de sobre-documentación de certificación que enmascara una inmadurez arquitectónica. El código está enfermo en su capa de persistencia y concurrencia.
