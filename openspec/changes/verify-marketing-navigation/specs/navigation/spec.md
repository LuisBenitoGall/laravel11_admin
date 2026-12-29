## ADDED Requirements
### Requirement: Integridad del recorrido de campañas
El ensayo SHALL distinguir cortes de transporte y errores de React sin alterar los permisos.
#### Scenario: Historial
- **WHEN** se abre Campañas, se recarga y se retrocede y avanza
- **THEN** los documentos recibidos coinciden con los enviados y las pantallas se montan sin excepciones
#### Scenario: Cambio y revocación
- **WHEN** se cambia de empresa y se revoca la pertenencia
- **THEN** se conserva el aislamiento y se cierra la sesión revocada
