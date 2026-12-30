## ADDED Requirements
### Requirement: Inicialización íntegra de catálogos
La carga inicial SHALL conservar cada identidad del origen en SQLite y MySQL sin modificar los catálogos ya poblados.
#### Scenario: Banco sin SWIFT ni LEI
- **WHEN** se abre el catálogo vacío con permiso
- **THEN** se guarda cada banco identificado por el nombre normalizado y los identificadores vacíos se guardan como null

#### Scenario: Acceso denegado
- **WHEN** falta el permiso del índice
- **THEN** no se inicia la carga

#### Scenario: Repetición
- **WHEN** se vuelve a abrir un catálogo poblado
- **THEN** las filas no cambian y la exportación conserva sus identidades

#### Scenario: Códigos repetidos y nombres compartidos
- **WHEN** varias filas tienen el mismo código alfabético o nombre normalizado
- **THEN** prevalece la última fila válida por código en orden de primera aparición del código, la primera divisa conserva el slug libre y las siguientes añaden su código sin alterar el nombre

#### Scenario: Solo quedan bajas lógicas
- **WHEN** no hay registros visibles y quedan históricos
- **THEN** se omiten las identidades eliminadas y se insertan solo las nuevas sin modificar ni restaurar las bajas
