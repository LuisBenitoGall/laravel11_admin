## MODIFIED Requirements
### Requirement: Controles de los listados
Cada tabla MUST ofrecer selección persistente de columnas, paginación y las acciones de exportación previstas en este patrón. Los listados con TableExporter MUST ofrecer Excel XLSX y PDF con los filtros activos y el mismo alcance de acceso que el listado, respetando las excepciones de permisos aprobadas.

#### Scenario: Configuración de columnas
- **WHEN** el usuario modifica las columnas visibles de una tabla
- **THEN** la selección se conserva para ese usuario y esa tabla.

#### Scenario: Descarga con TableExporter
- **WHEN** un usuario autorizado exporta un resultado filtrado con datos
- **THEN** puede descargar un XLSX o un PDF con las filas filtradas sin incluir datos ajenos a su ámbito
