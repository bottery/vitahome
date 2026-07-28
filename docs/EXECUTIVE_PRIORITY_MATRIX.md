# EXECUTIVE PRIORITY MATRIX

Matriz de priorización transversal consolidada por la PMO. Evalúa el peso relativo de cada capacidad usando ponderaciones equilibradas de todo el C-Suite.

**Fórmula de Ponderación (0 a 10 ptos por rubro):**
`Score = (Clínico * 0.3) + (Operativo * 0.25) + (Financiero * 0.2) + (Riesgo * 0.15) - (Complejidad * 0.1)`

| Capability | C. Clínico (30%) | C. Operativo (25%) | C. Financiero (20%) | C. Riesgo (15%) | Complejidad (-10%) | Score Final | Nivel Prioridad |
|------------|------------------|--------------------|---------------------|-----------------|--------------------|-------------|-----------------|
| `C-SEC/DEV` (Infra Core) | 0 | 5 | 5 | 10 (P0) | 3 | **3.45** | **GO-LIVE BLOCKER** |
| `C-CLI-010` (Triage Clínico) | 10 | 5 | 2 | 10 | 5 | **5.65** | **CRÍTICO** |
| `C-COO-003` (Pagos In-App) | 0 | 10 | 10 | 8 | 6 | **5.10** | **CRÍTICO** |
| `C-PRO-010` (No-Show SOS) | 8 | 8 | 8 | 8 | 4 | **6.80** | **CRÍTICO** |
| `C-CLI-013` (HC Offline Sync) | 10 | 2 | 0 | 8 | 6 | **4.10** | **ALTO** |
| `C-CLI-011` (Alergias CUM) | 10 | 2 | 2 | 10 | 8 | **4.60** | **ALTO** |
| `C-PRO-002` (Agenda Médica) | 0 | 10 | 8 | 5 | 5 | **4.35** | **ALTO** |
| `C-COO-xxx` (Auto-Dispatch) | 2 | 10 | 10 | 5 | 9 | **4.95** | **ALTO** |
| `C-PAC-002` (Beneficiarios) | 0 | 2 | 10 | 0 | 4 | **2.10** | **MEDIO** |
| `C-CLI-012` (Evolución HC) | 10 | 5 | 0 | 5 | 7 | **4.30** | **MEDIO** |
| `C-ADM-002` (BI / Analítica) | 0 | 5 | 8 | 2 | 6 | **2.55** | **BAJO** |

*Nota del PMO: `C-SEC/DEV` (Seguridad y Backups) tiene un Score artificialmente bajo en la matriz porque no genera valor clínico directo, pero es considerado "Bloqueante Perimetral" por el CTO, superponiéndose a la matriz matemática.*
