# ADR-001: Arquitectura MVC Vanilla

**Contexto:** El proyecto necesita una estructura base sólida.
**Problema:** Frameworks como Laravel o Symfony añaden peso innecesario, curva de aprendizaje y dependencia a ecosistemas comerciales para un MVP enfocado en simplicidad de despliegue.
**Alternativas:** Laravel, Symfony, Slim, Scripting plano.
**Decisión:** Desarrollar un Framework Core propio utilizando el patrón Modelo-Vista-Controlador (MVC) en PHP Vanilla.
**Consecuencias:** Control absoluto del código, máximo rendimiento, pero requiere escribir código base (router, wrappers) que ya existe en el mercado.
**Estado:** Vigente.
