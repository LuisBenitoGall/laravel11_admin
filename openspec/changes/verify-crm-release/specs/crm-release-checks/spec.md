## ADDED Requirements

### Requirement: Regresión y reversión del CRM
El CRM SHALL conservar los contratos funcionales y visuales de refactor-laravel13-php84 al actualizar la plataforma.

#### Scenario: Comparación
- **WHEN** se compilan las rutas
- **THEN** se mantienen los métodos y URL y solo cambian los dos nombres autorizados.

#### Scenario: Reversión
- **WHEN** se descarta la candidata
- **THEN** la referencia anterior arranca y pasa las pruebas de control en aislamiento.
