# Engineering Metrics

Las métricas oficiales de la AI Software Factory v2.0 permiten cuantificar objetivamente la deuda técnica estructural antes de alcanzar el entorno de pruebas.

## 1. Contract Compliance
* **Definición:** Porcentaje de llamadas a métodos inter-capas (Controller -> Service, Service -> Model) que cumplen estrictamente con la firma declarada (parámetros, tipos, visibilidad).
* **Cálculo:** `(Llamadas válidas / Llamadas totales) * 100`
* **Umbral Aceptable:** 100% obligatorio.

## 2. Route Integrity
* **Definición:** Proporción de rutas registradas en `routes.php` que se resuelven a un controlador y método instanciables y operativos.
* **Cálculo:** `(Rutas resueltas / Total de rutas) * 100`
* **Umbral Aceptable:** 100% obligatorio.

## 3. Database Integrity
* **Definición:** Nivel de consistencia entre las tablas/campos referenciados en los Modelos PHP y las migraciones SQL formales (`.sql`).
* **Cálculo:** `(Referencias válidas / Referencias totales en strings SQL) * 100`
* **Umbral Aceptable:** 100% obligatorio.

## 4. View Integrity
* **Definición:** Coherencia de variables inyectadas frente a variables consumidas, y respeto estricto de las reglas de variables reservadas (ADR-011).
* **Cálculo:** `(Variables seguras / Total de variables inyectadas) * 100`
* **Umbral Aceptable:** 100% obligatorio para prevención de errores 500 y colisiones.

## 5. Integration Score
* **Definición:** Promedio ponderado del cumplimiento transversal de los 4 pilares estructurales (Contracts, Routes, DB, Views). Mide la "salud arquitectónica" del código del Sprint.
* **Cálculo:** `Promedio(Contract, Route, DB, View Integrity)`
* **Umbral Aceptable:** 100%.

## 6. Build Readiness
* **Definición:** Estado booleano final que determina si el incremento de producto está técnicamente apto para despliegue al QA Funcional.
* **Valor Esperado:** `TRUE` (Solo si Integration Score == 100%).
