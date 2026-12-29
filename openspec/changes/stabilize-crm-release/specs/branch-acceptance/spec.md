## ADDED Requirements

### Requirement: Regresión completa de rama
El equipo SHALL vincular la aceptación de refactor_laravel13 a una revisión exacta y a evidencia de todos los ámbitos afectados.

#### Scenario: Candidata consolidada
- **WHEN** terminan las intervenciones funcionales y de dependencias
- **THEN** se prueban conjuntamente backend, interfaz, SSR, integraciones y operación en aislamiento antes del ensayo de infraestructura

#### Scenario: Cambios posteriores
- **WHEN** cambia el código, los bloqueos o la configuración de entrega después de la regresión
- **THEN** se invalida el dictamen anterior para la nueva candidata y se repite la verificación integral
