## ADDED Requirements
### Requirement: Modal de integración de Agenda
La interfaz SHALL conservar las rutas, permisos y sesión de schedule-google-calendar.
#### Scenario: Conexión y desconexión
- **WHEN** se abre el modal o se solicita conectar o desconectar
- **THEN** se consulta el estado de sesión, se navega hacia OAuth sin parámetros de identidad o se solicita confirmación antes de desconectar.
#### Scenario: Sincronización
- **WHEN** una sincronización manual queda incompleta
- **THEN** se informa del fallo sin adelantar la última fecha correcta y tras un reintento exitoso se actualizan estado y eventos del rango visible.
### Requirement: Aislamiento y errores del modal
El modal SHALL limitar datos y acciones al usuario y empresa vigentes.
#### Scenario: Cambio con operaciones pendientes
- **WHEN** cambia la empresa o el usuario
- **THEN** se cierra y limpia el modal, se invalidan confirmaciones pendientes y se descartan respuestas del contexto anterior.
#### Scenario: Estado incierto
- **WHEN** falla la lectura o la desconexión
- **THEN** se muestra un aviso traducido sin detalles técnicos, se conserva el último estado confirmado del contexto y se bloquean las acciones hasta consultar de nuevo al reabrir.
#### Scenario: Textos del modal
- **WHEN** el idioma es español, inglés o catalán
- **THEN** se usan textos españoles o ingleses de Google Calendar con respaldo español para catalán, sin modificar otros módulos.
