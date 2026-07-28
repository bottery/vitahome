# PROGRAM DEPENDENCY MAP

Mapeo de dependencias de la Program Management Office (PMO) para organizar la paralelización y cuellos de botella de la fábrica de software.

## Nivel 0: Pre-Requisitos de Producción (Bloqueantes Absolutos)
*Deben ejecutarse en solitario. Ningún otro programa sale a producción hasta que este esté resuelto.*
**[Programa A] Production Readiness** (Seguridad y Backups)
   ↓
*(Habilita)*
   ↓
## Nivel 1: Capa de Seguridad Transaccional (Release 1.0)
*Paralelizables entre sí, pero bloqueantes para el lanzamiento.*
**[Programa B.1]** Triage Automático (`C-CLI-010`)
**[Programa C.1]** Pasarela In-App (`C-COO-003`)
   ↓
*(Habilita)*
   ↓
## Nivel 2: Capa de Escalabilidad y Autonomía (Release 1.1)
*Requieren que los flujos básicos de la Release 1.0 estén funcionales.*
**[Programa C.2]** Agenda Autónoma Médica (`C-PRO-002`)
**[Programa B.2]** Protocolo No-Show SOS (`C-PRO-010`) -> *Depende de C.1 para cobrar penalidad automática.*
**[Programa B.3]** Vademécum Estructurado (`C-CLI-011`)
   ↓
*(Habilita)*
   ↓
## Nivel 3: Capa de Algoritmia e Integración (Release 1.2)
*Requieren que la autonomía humana esté resuelta.*
**[Programa C.3]** Auto-Dispatch Algorítmico (`C-COO-xxx`) -> *Depende de C.2 (Agenda) para que el algoritmo sepa a quién llamar.*
**[Programa D.1]** Beneficiarios Familiares (`C-PAC-002`) -> *Depende de C.1 para cobrar membresías.*
   ↓
*(Habilita)*
   ↓
## Nivel 4: Capa de Optimización Gerencial (Release 2.0)
**[Programa D.2]** Business Intelligence (`C-ADM-002`) -> *Independiente pero requiere volumen histórico.*
**[Programa D.3]** Dispersión de Nómina (`C-FIN-xxx`) -> *Independiente.*
