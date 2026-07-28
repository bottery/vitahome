# Memoria del Negocio (Business Rules)

Este documento registra las reglas del negocio de VitaHome. **No contiene detalles técnicos de implementación**.

## 1. Pacientes
El perfil de cliente de la aplicación.
- Un Paciente puede gestionar múltiples "Beneficiarios" (familiares o terceros bajo su cuenta).
- Límite de 10 beneficiarios por cuenta.
- Límite de 5 direcciones registradas.
- Cancelaciones anticipadas requieren un mínimo de 24 horas previas al servicio.

## 2. Profesionales
Proveedores del servicio de salud.
- Tienen franjas de disponibilidad configurables.
- Tienen un "Centro de Trabajo" que les muestra su agenda actual.
- Modalidades soportadas: Domicilio, Consultorio, Virtual.
- Deben aceptar explícitamente el servicio asignado.

## 3. Coordinadores
Personal operativo que gestiona la red logística de VitaHome.
- Poseen un Centro Operativo y Bandeja de Trabajo.
- Pueden reasignar profesionales si un servicio es rechazado o cancelado.
- Aprueban pagos manuales (transferencias).
- Reciben alertas de tiempo y disponibilidad.

## 4. Admin (SuperAdmin)
Gestión y supervisión ejecutiva de toda la plataforma.
- Tienen acceso a los KPIs estratégicos (Usuarios, Operaciones, Finanzas).
- Realizan auditoría sobre los roles y cuentas.

## 5. Historia Clínica
El registro de atención al paciente.
- **Single Encounter Rule**: Un Profesional no puede tener más de una atención iniciada en simultáneo.
- El registro es inmutable una vez firmado/cerrado por el profesional.
- Soporta múltiples adjuntos clínicos.

## 6. MCAI (Módulo de Calidad y Auditoría Interna)
Estructura encargada de auditar la calidad y legalidad de la documentación médica.

## 7. ICV (Índice de Calidad VitaHome)
Calificación interna de eficiencia. Depende de las calificaciones dadas por los pacientes y los tiempos de respuesta del profesional.

## 8. BIFM (Base Integral de Facturación Médica)
Reglas de pagos, tarifarios base por especialidad, y cortes de facturación para la nómina de los profesionales.
