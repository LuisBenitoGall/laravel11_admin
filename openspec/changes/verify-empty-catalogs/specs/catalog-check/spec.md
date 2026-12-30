## ADDED Requirements
### Requirement: Integridad al inicializar catálogos
La aceptación SHALL contrastar las filas persistidas con los identificadores de origen.

#### Scenario: Apertura desde catálogo vacío
- **WHEN** se abre dos veces el listado autorizado y se exporta
- **THEN** se registran estado HTTP, filas, estabilidad y pérdidas de identificadores

#### Scenario: Notas históricas
- **WHEN** se ejecuta la suite con MySQL
- **THEN** se comprueba la visibilidad y protección de notas sin empresa
