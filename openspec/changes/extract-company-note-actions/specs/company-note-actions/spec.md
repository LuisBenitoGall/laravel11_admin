## ADDED Requirements
### Requirement: Acciones de notas de empresa
El panel SHALL conservar las seis acciones sobre la nota seleccionada en el contexto de la ficha.
#### Scenario: Edición
- **WHEN** se cancela o guarda la edición
- **THEN** cancelar no escribe y guardar actualiza título y cuerpo tras éxito.
#### Scenario: Metadatos
- **WHEN** se cambia recordatorio, relevancia o fijación
- **THEN** se actualiza la nota correspondiente y las fijadas se ordenan primero.
#### Scenario: Archivo y baja
- **WHEN** se solicita archivar o eliminar
- **THEN** se requiere confirmación y solo se retira la tarjeta tras éxito.
#### Scenario: Denegación
- **WHEN** el servidor deniega la operación
- **THEN** la nota permanece visible y se informa del error.
