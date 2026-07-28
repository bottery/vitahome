# Plan de Ejecución Oficial — CQTP (Capability Execution 1.0)

**Documento Maestro:** Planificación Ejecutiva AI Factory v2.0  
**Business Capability:** Clinical Quality & Trust Platform (CQTP)  

---

## 1. Orden Oficial de Construcción

La construcción tecnológica debe seguir el ciclo de vida natural de los datos de calidad. 

### Paso 1: CQTP-01 (Motor de Encuestas Bidireccionales)
**¿Por qué es el primero?**
Justificación epistemológica de datos: No se puede calcular una métrica sin materia prima. La recolección del feedback del paciente en la finalización del servicio es la condición *sine qua non* de la Capability entera. Sin esto, el motor está vacío.

### Paso 2: CQTP-02 (Algoritmo de Cálculo ICV)
**¿Por qué es el segundo?**
Justificación lógica y temporal: Concluido el Paso 1, las encuestas comenzarán a acumularse. El motor algorítmico debe ser activado para digerir esta data cruda y convertirla en el valor indexado final (Índice de Confianza). Esta es la lógica *Backend pesada* de la Capability.

### Paso 3: CQTP-03 (Tableros de Reputación Operativa)
**¿Por qué es el tercero?**
Justificación de entrega de valor: Generar el índice ICV (Paso 2) sirve de poco si nadie lo lee. Al construir los tableros, el Coordinador adquiere el poder de dirigir las asignaciones futuras basándose en confianza clínica demostrada, cerrando el ciclo de valor de negocio inicial.

### Paso 4 (Post-MVP / Escala): CQTP-04 (Motor Automático de Consecuencias)
**¿Por qué es el último?**
Justificación de Riesgo Operativo: Suspender automáticamente médicos basándose en un algoritmo es de altísimo riesgo comercial para el Go-Live. El cálculo ICV (Paso 2) debe rodar por semanas en producción y ser monitoreado visualmente por el Coordinador (Paso 3) antes de delegarle autoridad de castigo autónomo al sistema (Paso 4). 

---

## 2. Lineamientos Inmutables para la Ejecución Técnica
- **Aislamiento de la lógica de negocio:** El algoritmo de recálculo (CQTP-02) nunca debe residir en Controladores. Se demandará una Arquitectura de Servicios dedicada.
- **Inmutabilidad:** Las respuestas crudas de los pacientes no pueden ser borradas ni editadas por la administración para no viciar el motor de confianza (Principio VOS-001).
