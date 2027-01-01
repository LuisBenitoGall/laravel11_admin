## ADDED Requirements
### Requirement: Listado de notas de empresa
El CRM SHALL conservar los permisos actuales y la separación de empresa activa y empresa objeto de la ficha.
#### Scenario: Filas visibles
- **WHEN** se abre una ficha autorizada
- **THEN** solo se incluyen notas no archivadas de la empresa activa sobre esa ficha, primero las fijadas y luego por fecha de creación descendente dentro de cada grupo.
#### Scenario: Filtro y páginas
- **WHEN** se introduce un término o se llega al final del contenedor
- **THEN** se aplica la búsqueda sin espacios exteriores tras 400 ms o se solicita la página siguiente del filtro vigente.
### Requirement: Vigencia de la consulta
El listado SHALL mostrar la consulta vigente sin repetir una nota ni trasladar datos entre contextos.
#### Scenario: Cambio y recarga
- **WHEN** cambia la empresa activa, la ficha o el usuario
- **THEN** se descartan filas y filtro anteriores y se inicia la primera página del nuevo contexto.
- **WHEN** se refresca la misma ficha o cambia el filtro
- **THEN** prevalece la consulta nueva aunque termine primero y se respeta el filtro vigente al refrescar.
#### Scenario: Páginas superpuestas
- **WHEN** un ID se repite al ampliar resultados
- **THEN** aparece una sola vez y se conserva el orden recibido en los empates de fecha y fijación.
#### Scenario: Error al ampliar
- **WHEN** falla una página adicional
- **THEN** se mantienen las notas anteriores y el reintento requiere salir y volver a entrar en el final de la lista.
