# RELEASE GOVERNANCE

Reglamento para el empaquetado, certificación y salida a producción de código.

## 1. Composición de una Release
Una Release oficial (Ej. v1.1.0) no es simplemente un commit en la rama `main`. Obligatoriamente debe contener:
- **Capabilities (Funcionalidades):** Solo aquellas listadas previamente en la `RELEASE_STRATEGY.md` que hayan alcanzado el estado `CERTIFIED`.
- **Mitigación de NCRs:** Inclusión de fixes documentados correspondientes a esa versión.
- **Release Notes:** Documento exhaustivo (`VERSION_X.X_RELEASE.md`) que resume los impactos operativos y funcionales para el negocio.

## 2. Certificación (Release Candidate)
- Una Release Candidate (RC) debe desplegarse en un entorno de **Staging** idéntico a producción (Clon de infraestructura y esquema BD).
- **QA Sign-Off:** Ejecución de regresión (Regression Testing) completa del Core.
- **Security Sign-Off:** Verificación de que no se introdujeron Secrets ni vulnerabilidades.
- Si un defecto P0 o P1 es detectado en la RC, el Release se aborta y vuelve a factoría. Se prohíbe el "Hotfixing en Staging".

## 3. Go-Live (Salida a Producción)
- **Ventana de Mantenimiento:** Todo despliegue debe programarse en la ventana de menor impacto transaccional (Ej. 03:00 AM), previo aviso a la PMO y Coordinación.
- **Condición de Backups:** Antes de ejecutar el CI/CD, el DBA debe certificar un Backup `Punto-en-el-Tiempo` de la base de datos de producción, no mayor a 5 minutos de antigüedad.
- **Autorización Final:** El comando de despliegue a Producción (Merge a Main / Trigger Pipeline) solo puede ser emitido o autorizado por el **CTO** tras validar el `RELEASE_STRATEGY.md` y verificar el DoD (Definition of Done) de las capacidades incluidas.

## 4. Rollback Automático
Si durante los 15 minutos posteriores al Go-Live, el APM (Application Performance Monitoring) detecta una caída de disponibilidad superior al 5% o un incremento masivo de Errores 500, el equipo DevOps está facultado para ejecutar un Rollback unilateral a la versión previa sin consultar al C-Suite.
