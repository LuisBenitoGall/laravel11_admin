## ADDED Requirements

### Requirement: Consulta rápida de campañas locales
El CRM SHALL permitir la vista rápida con marketing solo dentro de la empresa activa.

#### Scenario: Lectura local
- **WHEN** se consulta una campaña local con marketing
- **THEN** el panel muestra los datos básicos del listado sin exponer contactos ni relaciones y sin modificar la campaña

#### Scenario: Edición restringida
- **WHEN** el usuario tiene marketing pero carece de marketing-campaigns.edit
- **THEN** puede consultar sin enlace de edición y el editor autorizado recibe el enlace marketing-campaigns.edit

#### Scenario: Sin permiso o empresa ajena
- **WHEN** falta marketing o se solicita una campaña de otra empresa incluso como Super Admin
- **THEN** se devuelve 403 sin datos de la campaña

#### Scenario: Baja lógica
- **WHEN** se consulta una campaña eliminada con permiso
- **THEN** se devuelve 404
