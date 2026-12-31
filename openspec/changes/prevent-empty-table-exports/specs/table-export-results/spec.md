## ADDED Requirements
### Requirement: Descargas de listados con datos
TableExporter SHALL generar XLSX y PDF únicamente tras obtener filas válidas con los filtros y alcance vigentes.
#### Scenario: Consulta correcta sin filas
- **WHEN** la colección reconocida está vacía
- **THEN** se avisa de que no hay resultados sin generar un archivo
#### Scenario: Error de consulta o formato
- **WHEN** falla la red o HTTP, falta la colección o es inválida
- **THEN** se muestra un error traducido del formato elegido sin descargar ni exponer detalles técnicos
#### Scenario: Reintento con resultados
- **WHEN** una nueva consulta devuelve filas con el contrato estándar o una clave heredada declarada
- **THEN** se descarga una vez el formato elegido con las columnas exportables y los datos actuales
