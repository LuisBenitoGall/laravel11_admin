## ADDED Requirements
### Requirement: Lectura de notas de usuario
El listado SHALL mantener las notas del contacto de la empresa activa y las históricas sin empresa, salvo archivadas y eliminadas.
#### Scenario: Histórico
- **WHEN** se filtra la misma ficha desde dos empresas autorizadas
- **THEN** la nota sin empresa permanece visible y sus modificaciones y eliminación devuelven 403 incluso para Super Admin.
#### Scenario: Orden y búsqueda
- **WHEN** se filtra por título, cuerpo o etiqueta tras 400 ms
- **THEN** se mantiene el término sin espacios exteriores al paginar y refrescar, con fijadas primero, fecha descendente y orden de llegada en empates.
#### Scenario: Contexto y concurrencia
- **WHEN** se cambia de ficha, empresa o actor o se sustituye una consulta pendiente
- **THEN** se descartan respuestas anteriores y se reinician filtro y listado al cambiar de contexto.
#### Scenario: Desplazamiento
- **WHEN** una página adicional falla o repite identificadores
- **THEN** se conservan las filas anteriores, se reintenta al volver al final y se muestra una fila por ID.