## ADDED Requirements

### Requirement: Coste de autoría acotado
El catálogo SHALL cargar la autoría y sus relaciones sin consultas adicionales por cada fila y con el mismo alcance de empresa.

#### Scenario: Listado paginado
- **WHEN** aumenta la cantidad de productos de la página
- **THEN** el número de consultas de autoría permanece acotado y se conservan orden, autores, avatares, teléfonos y paginación

#### Scenario: Exportación
- **WHEN** se exportan varios productos filtrados
- **THEN** las relaciones se cargan en lote sin incluir productos ajenos ni cambiar la estructura de datos
