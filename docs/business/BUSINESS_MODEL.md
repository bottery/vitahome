# 🏢 Modelo de Negocio — VitaHome

## Descripción del Modelo
VitaHome se configura operativamente como una plataforma de **Software as a Service (SaaS)** con capacidades de adaptación B2B (Business-to-Business) y B2B2C (Business-to-Business-to-Consumer). Su arquitectura ligera y su naturaleza modular le permiten ser desplegada rápida y económicamente.

---

## Clientes y Segmentos Objetivo

1. **IPS (Instituciones Prestadoras de Salud) y Clínicas Pequeñas/Medianas:** Buscan digitalizar su proceso de citas, en especial sus áreas de atención domiciliaria y especialistas en consultorio.
2. **Redes de Médicos Independientes:** Agrupaciones de profesionales que necesitan una plataforma compartida para unificar su atención a pacientes, sin invertir millones en software propio.
3. **Empresas Corporativas / Medicina Prepagada:** Aseguradoras que deseen proporcionar una herramienta propia, ágil y de marca blanca para sus asegurados.

---

## Fuentes de Ingresos

1. **Licenciamiento SaaS (Mensualidad / Anualidad):** Cobro de un canon de arrendamiento del software a las IPS o agrupaciones médicas. El canon varía según el volumen de transacciones (citas gestionadas) y profesionales activos.
2. **Modelo Marca Blanca (White-label):** Implementaciones dedicadas y personalizadas para corporativos o aseguradoras que quieren correr la tecnología de VitaHome bajo sus propios colores corporativos en sus servidores propios (Licenciamiento On-Premise Híbrido).
3. **Mantenimiento y Soporte Técnico:** Servicios de actualización, monitoreo y respaldo técnico continuos.

---

## Escalabilidad del Modelo

El modelo goza de **altísima escalabilidad tecnológica y financiera**:

- **Bajo costo operativo (Opex):** La decisión arquitectónica de utilizar PHP 8+, MySQL y compatibilidad con hosting compartido (en etapas iniciales) o servidores cloud estandarizados permite que el costo de despliegue sea una fracción minúscula frente a sistemas basados en microservicios complejos.
- **Multicliente (Multi-tenant ready):** Aunque el MVP actual está estructurado para una sola institución administradora, la base relacional tiene las fundaciones para escalar a un modelo donde múltiples clínicas puedan operar bajo una sola sombrilla.
- **Agilidad de Despliegue:** Al no depender de las tiendas de aplicaciones (App Store / Google Play) por su formato PWA, las actualizaciones, despliegues y correcciones se aplican en tiempo real y de manera simultánea para toda la base de clientes.
