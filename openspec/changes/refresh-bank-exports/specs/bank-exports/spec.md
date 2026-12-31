## ADDED Requirements
### Requirement: Vigencia de la exportación de bancos
La exportación SHALL devolver bajo banks todas las filas actuales del listado filtrado en el mismo orden sin restringirse a la página visible.
#### Scenario: Escritura posterior a una exportación
- **WHEN** se repite la petición tras un alta, edición, cambio de estado o baja lógica
- **THEN** los datos coinciden inmediatamente con el conjunto de páginas del listado sin reutilizar filas antiguas
#### Scenario: Sin coincidencias
- **WHEN** el filtro no devuelve bancos
- **THEN** se entrega la colección vacía sin inicializar el catálogo por exportar
#### Scenario: Acceso denegado
- **WHEN** falta el permiso o el módulo del listado
- **THEN** no se exponen filas
