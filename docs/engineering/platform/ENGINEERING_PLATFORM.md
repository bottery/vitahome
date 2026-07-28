# Engineering Quality Platform

Este documento establece la arquitectura oficial de validación automática para la AI Software Factory v2.0, diseñada para detectar desviaciones estructurales (como las ocurridas en CQTP-01) antes de que el código alcance la fase de QA.

## 1. Database Validator
* **Objetivo:** Garantizar la sincronía absoluta entre el esquema de base de datos oficial (Migraciones/SQL) y los Modelos de la aplicación.
* **Responsabilidad:** Prevenir errores fatales de "Table not found" o "Column not found".
* **Entradas:** Archivos `.sql` de migraciones y clases de Modelos (`/app/models/`).
* **Salidas:** Reporte de consistencia Entidad-Relación.
* **Reglas:**
  * Un Modelo no puede invocar una tabla no declarada en un archivo `.sql` oficial.
  * Todas las claves foráneas (FK) deben estar respaldadas por tablas reales.
* **Dependencias:** Parseador SQL y Analizador Estático de PHP (AST).
* **Riesgos:** Falsos positivos por queries dinámicos complejos.
* **Casos de uso:** Validar si un Agente Frontend/Backend asume tablas inexistentes.
* **Integración AI Factory:** Se ejecuta en el Pipeline como la Fase 1. Rechaza automáticamente el código del Agente Backend si hay divergencia.

## 2. Contract Validator
* **Objetivo:** Asegurar que las firmas de métodos (contratos) coincidan estrictamente entre Controladores, Servicios y Repositorios.
* **Responsabilidad:** Evitar violaciones de contrato y llamadas a métodos indefinidos (`Call to undefined method`).
* **Entradas:** Clases de Controladores (`/app/controllers/`) y Servicios (`/app/services/`).
* **Salidas:** Matriz de dependencias y reporte de métodos huérfanos/inexistentes.
* **Reglas:**
  * Si un Controlador invoca `$service->metodo()`, el método DEBE existir y ser `public`.
  * Los parámetros pasados deben coincidir en cantidad y tipo con la firma.
* **Dependencias:** PHPStan o analizador de código estático (Reflection API).
* **Riesgos:** Dificultad para rastrear métodos dinámicos (aunque no se usan en el MVC Vanilla).
* **Casos de uso:** Prevención de colisiones como la de CQTP-01 (`CalidadController` llamando a métodos fantasma).
* **Integración AI Factory:** Fase 2 del Pipeline. Alerta al Agente Arquitecto si el Backend viola el Implementation Plan.

## 3. Route Validator
* **Objetivo:** Verificar la integridad del enrutador central de la aplicación.
* **Responsabilidad:** Evitar endpoints rotos, métodos no permitidos o controladores inexistentes vinculados en `routes.php`.
* **Entradas:** Archivo `config/routes.php` y Controladores instanciables.
* **Salidas:** Verificación 1-a-1 de Endpoints vs Métodos reales.
* **Reglas:**
  * Cada ruta declarada debe apuntar a una combinación `[ClaseController, Metodo]` que exista y sea instanciable.
  * Ningún controlador huérfano (no enrutado) debe existir sin justificación en producción.
* **Dependencias:** Reflection API.
* **Riesgos:** Errores de sintaxis en `routes.php` podrían romper todo el validador.
* **Casos de uso:** Detección temprana de controladores obsoletos enrutados erróneamente.
* **Integración AI Factory:** Fase 3 del Pipeline. 

## 4. View Contract Validator
* **Objetivo:** Asegurar que las Vistas (HTML/PHP) reciban exactamente las variables que el Controlador promete enviar.
* **Responsabilidad:** Evitar `Undefined variable` y fallos de renderizado que rompan la experiencia (UI).
* **Entradas:** Archivos de Vista (`/views/`) y parámetros pasados en el motor `View::render()`.
* **Salidas:** Mapeo de variables inyectadas vs variables esperadas.
* **Reglas:**
  * La Vista no puede usar variables no declaradas.
  * No deben existir colisiones con variables reservadas (ADR-011).
* **Dependencias:** Motor de parseo de AST para extraer claves del array de `View::render()`.
* **Riesgos:** Difícil análisis estático si el array de vista se genera dinámicamente.
* **Casos de uso:** Evitar colisiones de variables como en el Bug-043.
* **Integración AI Factory:** Fase 4 del Pipeline. 

## 5. Integration Validator
* **Objetivo:** Confirmar que todos los componentes modulares funcionan en conjunto de manera segura e ininterrumpida.
* **Responsabilidad:** Orquestar y consolidar los resultados de los 4 validadores anteriores.
* **Entradas:** Logs y salidas de los validadores.
* **Salidas:** Certificado de "Integration Score" y "Build Readiness".
* **Reglas:**
  * Falla global (Hard Fail) si algún validador retorna un error severo.
* **Dependencias:** Todos los validadores previos.
* **Riesgos:** Overhead de procesamiento si el proyecto escala masivamente.
* **Casos de uso:** Compuerta final antes de permitir intervención del agente de QA Funcional.
* **Integración AI Factory:** Genera el dictamen final para el Integration Gate 2.0.
