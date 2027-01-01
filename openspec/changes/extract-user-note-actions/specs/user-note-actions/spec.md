## ADDED Requirements
### Requirement: Acciones de notas de usuario
El panel SHALL conservar las acciones de la ficha y las restricciones del servidor.
#### Scenario: Edición y metadatos
- **WHEN** se modifica una nota local
- **THEN** se conservan título, cuerpo HTML, recordatorio local, relevancia y orden por fijación según las respuestas recibidas.
#### Scenario: Retirada
- **WHEN** se solicita archivo o baja
- **THEN** se pide confirmación y solo se retira la tarjeta tras éxito.
#### Scenario: Histórico
- **WHEN** la nota carece de empresa
- **THEN** permanece visible y el servidor deniega las seis escrituras incluso a Super Admin. Ante un 403 la tarjeta permanece y se muestra aviso.
#### Scenario: Regresión conjunta
- **WHEN** se navega entre contextos y se usan acciones en ambos paneles
- **THEN** cada uno mantiene su propio listado y usa las rutas de su entidad.
