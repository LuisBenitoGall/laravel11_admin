## ADDED Requirements
### Requirement: Baja confirmada de funcionalidades
La pestaña SHALL respetar el módulo seleccionado y evitar lecturas repetidas.
#### Scenario: Permiso y cancelación
- **WHEN** falta el permiso o el operador cancela
- **THEN** sin permiso se oculta el botón y el servidor deniega el DELETE. Cancelar no envía peticiones.
#### Scenario: Baja
- **WHEN** se confirma una baja autorizada
- **THEN** se envía un DELETE de la fila y se recarga una vez el módulo al completarse.
