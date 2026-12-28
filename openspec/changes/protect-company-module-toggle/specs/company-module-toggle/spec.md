## ADDED Requirements

### Requirement: Autorización para cambiar módulos
El CRM SHALL exigir company-modules.index antes de activar o desactivar módulos y operar solo sobre la empresa activa.

#### Scenario: Sin permiso
- **WHEN** se solicita el cambio de un módulo vinculado o sin vincular sin el permiso del listado
- **THEN** se devuelve 403 sin cambiar vínculos ni módulos de sesión

#### Scenario: Con permiso
- **WHEN** el actor autorizado envía otra empresa en el cuerpo
- **THEN** solo cambia el vínculo de la empresa activa, se actualiza la sesión y se redirige al listado

#### Scenario: Solicitud directa fuera de la oferta visible
- **WHEN** se presenta con permiso un módulo inactivo o de otro nivel
- **THEN** se conserva la activación y desactivación directa aunque el listado solo ofrezca módulos activos de nivel 3
