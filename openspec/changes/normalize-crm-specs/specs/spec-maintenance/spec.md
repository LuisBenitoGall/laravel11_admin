## ADDED Requirements
### Requirement: Integridad documental
La normalización SHALL conservar las reglas y escenarios originales de cada dominio.
#### Scenario: Validación global
- **WHEN** se valida todo el repositorio OpenSpec en modo estricto
- **THEN** se aceptan las especificaciones y los cambios, incluidos los documentos anidados.
#### Scenario: Comparación de contenido
- **WHEN** se contrasta el resultado con la revisión previa
- **THEN** las reglas históricas permanecen documentadas y no se cambian permisos ni comportamiento.
