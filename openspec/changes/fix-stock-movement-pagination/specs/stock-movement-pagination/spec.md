## ADDED Requirements
### Requirement: Continuidad del listado de movimientos
La paginación SHALL conservar filtros, orden, tamaño y estado local al navegar por stock-movements.index.
#### Scenario: Avance y retorno filtrados
- **WHEN** se pasa de la primera página a la segunda y se vuelve con filtro y orden explícito
- **THEN** solo cambia el número de página y se recuperan las filas iniciales
#### Scenario: Orden predeterminado
- **WHEN** la consulta no fija orden
- **THEN** se mantiene el orden descendente por nombre del servidor sin imponer otro desde el cliente
#### Scenario: Enlace deshabilitado
- **WHEN** el enlace carece de destino
- **THEN** no se realiza ninguna navegación
