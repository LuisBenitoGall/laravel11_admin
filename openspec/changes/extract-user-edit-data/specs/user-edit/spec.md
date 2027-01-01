## ADDED Requirements
### Requirement: Edición de usuarios en extract-user-edit-data
El CRM SHALL conservar el contexto de la empresa activa al editar usuarios.
#### Scenario: Perfil y permisos
- **WHEN** se abre una ficha desde users.edit
- **THEN** se exige el permiso y el perfil depende de la identidad autenticada aunque se fuerce el parámetro.
#### Scenario: Maestro compartido
- **WHEN** hay pertenencias en varias empresas
- **THEN** se conservan las pertenencias globales y el contexto CRM, categorías y centros de coste de la activa.
