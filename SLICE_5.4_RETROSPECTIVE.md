# 🧠 Retrospectiva — Vertical Slice 5.4 (Historia Clínica)

**Fecha:** 2026-06-23  
**Área:** Clinical Core (Cierre de Atención Médica)

## 1. Análisis Técnico y Soluciones Implementadas

El Slice 5.4 representó un desafío particular por la interacción entre **Base de Datos** y **Sistema de Archivos** dentro del mismo bloque transaccional.

### Uso de Constantes (`ROOT_PATH` vs `BASE_PATH`)
- **Problema:** Un error bloqueante crítico (BUG-031) se originó debido al intento de usar `BASE_PATH` en la capa de servicios para ubicar el directorio de adjuntos. Esta constante no forma parte del Bootstrapping global (donde sí reside `ROOT_PATH`).
- **Solución:** La corrección en Hotfix_004 reemplazando `BASE_PATH` por `ROOT_PATH` demostró la necesidad de depender rigurosamente del Core MVC nativo. 
- **Lección:** Las constantes de sistema deben estar claramente inventariadas en la documentación técnica para evitar llamadas especulativas.

### Transaccionalidad Híbrida (BD + I/O)
- **Problema:** Enviar archivos al File System introduce un punto de fallo asíncrono no nativo de SQL. Si la BD es exitosa pero la escritura falla (ej. permisos), se generan registros huérfanos. Si la escritura es exitosa pero la BD falla, se generan archivos basura.
- **Solución:** Se implementó una lógica de "Preparar y Validar", donde `move_uploaded_file` se ejecuta dentro del `try`. Si falla, el bloque lanza una excepción controlada, forzando un `$solicitudModel->rollBack()` y revirtiendo todos los cambios en la BD.
- **Lección:** El File System siempre debe condicionar la transición de la máquina de estados. Nunca hacer Commit antes de confirmar la integridad del archivo en disco.

### Validación MIME (`finfo`)
- **Problema:** La validación superficial (`$_FILES['type']` o extensión del nombre) permite la inyección de scripts encubiertos (ej. `shell.php.png`).
- **Solución:** Se utilizó instanciación estricta de `finfo(FILEINFO_MIME_TYPE)` para leer los *magic numbers* del archivo, junto con una verificación restrictiva contra una lista blanca (`allowedMimes = ['application/pdf', 'image/jpeg', ...]`).
- **Lección:** Jamás confiar en las cabeceras de la petición enviada por el cliente. Las validaciones criptográficas y binarias son obligatorias en entornos de telemedicina por normatividad técnica (Ley Habeas Data/Historia Clínica).

## 2. Puntos Fuertes (Lo que hicimos bien)
1. **Control de Concurrencia:** La validación de seguridad impidió duplicar registros ante ráfagas (double-clicks).
2. **Robustez Transaccional:** El fallo transversal de PHP (BUG-031) sirvió inesperadamente como una "prueba de fuego" de nuestra capacidad de Rollback, evidenciando que el motor de resiliencia DB funciona a la perfección.

## 3. Acciones a Mejorar
1. **Testing de I/O en Windows:** Las limitaciones de Windows con `chmod` hicieron que las pruebas de I/O puro requirieran estrategias mixtas. Para futuros proyectos, es imperativo establecer un entorno virtualizado (Docker/Linux) que simule correctamente el árbol de permisos de producción.
2. **Definiciones Base:** Es crucial mantener un linter activo en los Servicios PHP para detectar el uso de constantes globales inexistentes antes de fusionar el código.

---
**Documento redactado por:** QA Agent & PMO VitaHome.
