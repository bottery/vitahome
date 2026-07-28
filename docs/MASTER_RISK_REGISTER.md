# MASTER RISK REGISTER

Registro integral de riesgos consolidados de todas las direcciones (CTO, COO, CFO, CMO). 

## P0: Riesgos Críticos (Resolución Inmediata - Bloquean Go-Live)
| ID Riesgo | Origen | Descripción | Impacto |
|-----------|--------|-------------|---------|
| **MR-001** | CTO/Sec | Credenciales de Base de Datos expuestas en código fuente. | Fuga de PHI. |
| **MR-002** | CTO/Dev | Falta de política de Backups y scripts de Restauración. | Pérdida total de datos. |
| **MR-003** | CMO | Falta de Triage in-app que bloquee urgencias (Código Rojo). | Mortalidad del paciente. |
| **MR-004** | CFO/COO | Fraude por dependencia de comprobantes de pago manuales vía WhatsApp. | Quiebra de flujo de caja. |

## P1: Riesgos Altos (Resolución en Release 1.1)
| ID Riesgo | Origen | Descripción | Impacto |
|-----------|--------|-------------|---------|
| **MR-005** | CMO | Iatrogenia por formulación libre sin alertas de Alergias. | Demandas médicas. |
| **MR-006** | CMO/COO | Ausencia de Protocolo No-Show (Paciente no abre la puerta). | Omisión de socorro y pérdida OPEX. |
| **MR-007** | COO | Ausencia de agenda autónoma médica (Vacaciones/bloqueos). | Cuellos de botella de llamadas. |

## P2: Riesgos Medios (Resolución en Release 1.2)
| ID Riesgo | Origen | Descripción | Impacto |
|-----------|--------|-------------|---------|
| **MR-008** | COO | Asignación manual humana (Saturación a los 500 pacientes/día). | Imposibilidad de escalamiento. |
| **MR-009** | CMO | Falta de continuidad de cuidado longitudinal (Línea de vida). | Fragmentación médica de crónicos. |

## P3: Riesgos Bajos (Resolución en Release 2.0)
| ID Riesgo | Origen | Descripción | Impacto |
|-----------|--------|-------------|---------|
| **MR-010** | CFO | Pagos manuales masivos de liquidaciones (BIFM a Banco). | Errores de tipeo, fricción en tesorería. |
| **MR-011** | CTO/Ops | Ausencia de módulos de configuración in-app dinámicos. | Dependencia de IT para cambiar reglas de negocio. |
