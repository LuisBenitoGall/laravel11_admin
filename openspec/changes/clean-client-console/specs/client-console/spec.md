## ADDED Requirements
### Requirement: Consola del cliente sin datos de formularios
El cliente auditado SHALL conservar los diagnósticos de operación sin imprimir formularios, registros, parámetros de ruta, respuestas ni excepciones completas.
#### Scenario: Selección, escritura y guardado
- **WHEN** se introducen datos o se completa una petición
- **THEN** se conservan los cambios de estado y los callbacks funcionales sin mensajes de depuración
#### Scenario: Error o aviso
- **WHEN** una de las operaciones revisadas falla
- **THEN** se conserva el nivel del diagnóstico y el tratamiento visible sin incluir datos variables salvo el código HTTP de StatusButton
