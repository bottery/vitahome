# Organigrama del Ecosistema de Agentes IA

```mermaid
graph TD
    CTO[CTO / Stakeholder]
    CAIA[Chief AI Architect & Agent Governor]
    PMO[PMO VitaHome]
    ARCH[Arquitecto Principal]
    BE_SNR[Backend PHP Senior]
    BE_APP[Backend PHP VitaHome]
    FE[Frontend]
    DBA[DBA]
    QA_A[QA Architecture]
    QA_F[QA Functional]

    CTO -->|Estrategia y Aprobación| CAIA
    CAIA -->|Gobierno de Prompts y Procesos| PMO
    PMO -->|Gestión de Sprints| ARCH
    ARCH -->|Diseño Técnico y MVC| BE_SNR
    ARCH -->|Diseño Técnico y MVC| BE_APP
    ARCH -->|Diseño Técnico y UI| FE
    ARCH -->|Requerimientos de Datos| DBA
    
    BE_SNR -->|Desarrollo Core| QA_A
    BE_APP -->|Lógica de Negocio| QA_A
    FE -->|Interfaces Visuales| QA_A
    
    QA_A -->|Validación Técnica| QA_F
    QA_F -->|Certificación Funcional| PMO
    PMO -->|Release| CTO

    classDef human fill:#1f77b4,stroke:#fff,stroke-width:2px,color:#fff;
    classDef governor fill:#8c564b,stroke:#fff,stroke-width:2px,color:#fff;
    classDef management fill:#ff7f0e,stroke:#fff,stroke-width:2px,color:#fff;
    classDef technical fill:#2ca02c,stroke:#fff,stroke-width:2px,color:#fff;
    classDef dev fill:#d62728,stroke:#fff,stroke-width:2px,color:#fff;
    classDef qa fill:#9467bd,stroke:#fff,stroke-width:2px,color:#fff;

    class CTO human;
    class CAIA governor;
    class PMO management;
    class ARCH,DBA technical;
    class BE_SNR,BE_APP,FE dev;
    class QA_A,QA_F qa;
```

## Relaciones Funcionales y Flujos de Comunicación
- **Top-Down (Estrategia a Ejecución)**: CTO define el "Qué", CAIA define el "Cómo Metodológico", PMO controla el "Cuándo", Arquitectura define el "Cómo Técnico".
- **Bottom-Up (Ejecución a Validación)**: Devs (Backend/Frontend) reportan a QA. QA valida y eleva al PMO. PMO consolida y presenta al CTO.
- **Horizontal (Inter-dev)**: Frontend y Backend se comunican a través de los contratos definidos en el Implementation Plan; no se alteran el código mutuamente.
