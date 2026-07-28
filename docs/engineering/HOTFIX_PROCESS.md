# Proceso de Hotfix

## 1. Cómo nace un Hotfix
Un Hotfix se genera cuando se detecta un error crítico en producción (QA Funcional, Usuarios o Arquitectura reportan el issue).

## 2. Quién lo autoriza
Exclusivamente el CTO autoriza la apertura y ejecución de un Hotfix.

## 3. Quién lo desarrolla
Dependiendo del origen:
- Backend PHP VitaHome (lógica de negocio).
- Backend PHP Senior (error en el core).
- Frontend (error visual/UI).

## 4. Quién lo certifica
QA Arquitectura y QA Funcional verifican el arreglo. El CTO otorga la Certificación final.

## 5. Cómo se cierra
Se actualiza el CHANGELOG, se genera el documento de Hotfix (basado en el template), y se hace el merge al branch principal.

## 6. De Hotfix de Aplicación a Hotfix del Framework Core
Si un problema en la Aplicación revela que la causa raíz está en el framework (ej. BaseController), el Hotfix se eleva. El Backend Senior interviene y el cambio se versiona independientemente (Core update).
