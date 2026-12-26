## ADDED Requirements
### Requirement: Datos de contacto
La suite SHALL comprobar la gestión de teléfonos, correos y direcciones sin cambiar las reglas actuales del maestro compartido.
#### Scenario: Contacto compartido
- **WHEN** se editan los datos de un usuario compartido
- **THEN** se verifica la persistencia por propietario, la normalización y el cambio de principal donde corresponda.
#### Scenario: Ficha de empresa
- **WHEN** se gestionan teléfonos y correos de empresa
- **THEN** el listado y el principal corresponden al propietario solicitado y se documentan los permisos existentes.
### Requirement: Notas de usuario
Las notas SHALL respetar la empresa activa incluso para Super Admin.
#### Scenario: Dos empresas
- **WHEN** ambas empresas tienen notas del mismo usuario
- **THEN** la consulta y las modificaciones no alcanzan las notas de la otra empresa.
#### Scenario: Nota sin empresa
- **WHEN** el usuario consulta una nota histórica sin empresa
- **THEN** puede verla en el listado pero no modificarla ni eliminarla.
