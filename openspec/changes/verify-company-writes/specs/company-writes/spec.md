## ADDED Requirements
### Requirement: Escrituras autenticadas
La suite SHALL comprobar resultados persistidos y denegaciones para operaciones de empresa.
#### Scenario: Gestión autorizada
- **WHEN** un usuario autorizado crea, actualiza, cambia el estado y elimina un registro propio del módulo
- **THEN** los cambios se reflejan en la empresa activa y se conservan los contratos de respuesta.
#### Scenario: Acceso sin permiso o fuera de empresa
- **WHEN** falta el permiso o un registro pertenece a otra empresa incluso para Super Admin
- **THEN** la operación se deniega sin modificar el registro ni sus archivos.
#### Scenario: Notas de empresa
- **WHEN** se modifica una nota propia y se gestionan recordatorio, relevancia, fijación y archivo
- **THEN** se conserva la propiedad y una nota archivada no queda fijada.
