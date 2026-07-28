# Conocimiento del Proyecto VitaHome

Este documento actúa como la entrada principal al contexto del proyecto para cualquier agente de inteligencia artificial de la Software Factory.

## ¿Qué es VitaHome?
VitaHome es una plataforma integral de servicios médicos a domicilio, consultorio y virtual, diseñada exclusivamente para el mercado de Colombia (COP, UTC-5).

## ¿Cómo está construido?
El proyecto utiliza un stack puramente Vanilla para maximizar rendimiento y reducir dependencias:
- PHP 8+ (Estricto, tipado)
- MySQL 8+ (Transaccional, InnoDB)
- CSS Vanilla (Metodología BEM)
- Vanilla JS (Módulos ES6+)
- PWA (Progressive Web App)

## ¿Qué Framework utiliza?
Se emplea un **Framework Core Propio**. No se utilizan frameworks comerciales como Laravel, Symfony o React. Toda la estructura es MVC clásico implementado desde cero para tener control absoluto de la seguridad y el flujo.

## ¿Cuáles son los módulos existentes?
- **Fase 0**: Fundamentos Técnicos (Core, Database, CSS System).
- **Fase 1**: Autenticación y Seguridad (Login, Registro, Sesiones, Middleware).
- **Fases Activas (Dashboards y Vertical Slices)**:
  - Epic 04: Centro Operativo del Coordinador.
  - Vertical Slice 5.1 a 5.4: Agenda, Aceptación/Rechazo, Historia Clínica.
  - Epic 06: Centro de Control Administrativo (Panel Admin).

## ¿Cuál es el Roadmap?
El MVP consta de 13 fases estructurales. Actualmente la plataforma ha culminado los núcleos de Autenticación, Operación del Profesional y Coordinador, y está finalizando los perfiles Administrativos. Posteriormente se abordarán Pagos, Calificaciones y Soporte.

## ¿Cuáles son los agentes?
El ecosistema ("AI Software Factory") opera con 10 roles sintéticos/humanos:
1. CTO (Humano/Dirección)
2. Chief AI Architect & Agent Governor
3. PMO VitaHome
4. Arquitecto Principal
5. Backend PHP Senior
6. Backend PHP VitaHome
7. Frontend
8. DBA
9. QA Architecture
10. QA Functional

## ¿Cuáles son las reglas principales?
1. Desarrollo **Sin Deuda Técnica** obligatoriamente.
2. Cumplimiento estricto del patrón MVC (Modelo, Vista, Controlador + Servicios).
3. Todo código está sujeto a **Quality Gates** estrictos.
4. Queda prohibida la introducción de librerías de terceros (JS/PHP) sin aprobación explícita de Arquitectura y CTO.
5. Todo desarrollo inicia con un *Implementation Plan* y finaliza con un *Walkthrough* y *QA Report*.
