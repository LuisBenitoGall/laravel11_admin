## ADDED Requirements
### Requirement: Aceptación por recorrido
La evidencia SHALL separar validación, persistencia, permisos, descarga y limitaciones.
#### Scenario: Alta en navegador
- **WHEN** se envía un formulario inválido y después uno válido
- **THEN** se identifica el rechazo y se contrasta el registro guardado en la base desechable
