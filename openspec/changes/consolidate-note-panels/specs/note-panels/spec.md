## ADDED Requirements
### Requirement: Panel compartido de notas
El componente compartido SHALL conservar los contratos de las fichas de empresa y usuario con estado independiente.
#### Scenario: Autor y errores
- **WHEN** se recibe una nota con usuario y propietario distintos y se deniega una baja
- **THEN** empresa prioriza el usuario y la ficha de usuario muestra el propietario. Cada panel muestra su propio mensaje sin retirar la tarjeta.
#### Scenario: Lectura
- **WHEN** cambia el contexto o se reemplaza una consulta pendiente
- **THEN** se descartan respuestas obsoletas, se conserva el filtro al refrescar y se mantienen orden, deduplicación y reintento al volver al final.
#### Scenario: Acciones
- **WHEN** se edita, modifica recordatorio o relevancia, fija, archiva o elimina una nota
- **THEN** cada entrada conserva sus rutas, identificadores, cargas útiles, confirmaciones y cambios visibles.
#### Scenario: Acceso
- **WHEN** se intenta modificar una nota de otra empresa o una histórica sin empresa
- **THEN** se mantiene el rechazo del servidor y las históricas siguen visibles.
