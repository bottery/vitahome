# ADR-004: Framework Core Propio

**Contexto:** Separación de responsabilidades entre infraestructura y negocio.
**Problema:** Al no usar un framework comercial, el código de ruteo, sesión y base de datos podría mezclarse con los controladores de VitaHome.
**Alternativas:** Todo en un mismo espacio, o carpeta separada.
**Decisión:** Crear el `Framework Core Propio` aislando el código base en una carpeta inmutable (`/core/`) administrada solo por un Backend Senior.
**Consecuencias:** Protege el núcleo del sistema, evita sobreescrituras accidentales por agentes de nivel de aplicación.
**Estado:** Vigente.
