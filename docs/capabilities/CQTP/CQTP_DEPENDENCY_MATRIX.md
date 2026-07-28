# Matriz de Dependencias (CQTP)

La siguiente matriz establece las restricciones lógicas y temporales de ejecución entre los Slices de la plataforma Clinical Quality & Trust.

| Slice | Nombre del Componente | Bloqueado Por (Depende de) | Bloquea A (Predecesor de) | Paralelizable con |
|---|---|---|---|---|
| **CQTP-01** | Motor de Encuestas | Finalización del Servicio Médico (Core Clínico Externo) | CQTP-02 | (Ninguno de esta capability) |
| **CQTP-02** | Algoritmo de Cálculo ICV | CQTP-01 | CQTP-03, CQTP-04 | CQTP-03 (UI mockeada) |
| **CQTP-03** | Tableros de Reputación | CQTP-02 | Ninguno | CQTP-04 |
| **CQTP-04** | Motor Automático Consecuencias | CQTP-02 | Ninguno | CQTP-03 |

---

## Análisis de Rutas
- **Ruta Crítica Indispensable:** `Core Clínico -> CQTP-01 -> CQTP-02`. Sin encuestas no hay data; sin data, el cálculo del ICV falla. Estos dos deben forjarse en estricta secuencia para liberar el MVP funcional.
- **Rutas Secundarias (Bifurcación):** Una vez estabilizado el CQTP-02 (La API del ICV existe y arroja números confiables), el desarrollo puede paralelizarse. Frontend puede consumir la API para levantar tableros (CQTP-03) al mismo tiempo que un Cron/Worker Backend procesa penalizaciones nocturnas (CQTP-04).
