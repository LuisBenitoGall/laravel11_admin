## ADDED Requirements
### Requirement: Equivalencia de la leyenda CRM
El listado SHALL mantener table.activeFiltersLegend con el formato y orden existentes y sin cambiar las filas ni el modo de creación de listas.
#### Scenario: Filtros combinados
- **WHEN** se envían cabeceras y filtros avanzados
- **THEN** cada entrada conserva key, scope, path, label y value con traducciones de la petición y en el mismo orden
#### Scenario: Contexto de empresa
- **WHEN** se pide un centro de coste local, ajeno o inexistente
- **THEN** solo se resuelve el nombre en la empresa activa y en otro caso se usa el identificador textual
#### Scenario: Compatibilidad
- **WHEN** se reciben sexo en formato antiguo, fechas parciales, identificadores sin nombre o filtros vacíos
- **THEN** se conserva la presentación anterior incluidas las claves de caché geográficas
