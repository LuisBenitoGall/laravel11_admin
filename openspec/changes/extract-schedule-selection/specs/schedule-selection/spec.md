## ADDED Requirements
### Requirement: Selección en FullCalendar
La página SHALL mantener la vista y consultar el rango visible al cambiar las agendas.
#### Scenario: Selección con agenda compartida
- **WHEN** se cambia de selección en la vista semanal
- **THEN** se conserva la semana y se consultan los identificadores seleccionados con inicio y fin ISO.
#### Scenario: Permisos
- **WHEN** se presentan agendas propias, editables y de lectura
- **THEN** se mantienen los controles según las capacidades recibidas y la propiedad.
### Requirement: Preferencias y respuestas vigentes
La agenda SHALL aislar preferencias por empresa y usuario y mostrar solo eventos de la consulta vigente.
#### Scenario: Cambio sin desmontar
- **WHEN** cambia la empresa, el usuario o la disponibilidad de sus agendas
- **THEN** se descartan identificadores no visibles, se vacían los eventos anteriores y se usa selección vacía si no hay preferencias válidas sin copiar preferencias entre contextos.
#### Scenario: Respuestas desordenadas
- **WHEN** se modifica la selección o el intervalo o se desmarcan todas antes de recibir respuesta
- **THEN** una respuesta o error anterior no puede sustituir eventos ni finalizar el indicador de carga actual.
