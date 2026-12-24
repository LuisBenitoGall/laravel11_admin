## ADDED Requirements

### Requirement: Laravel 12 sobre PHP 8.4
El CRM SHALL conservar los contratos funcionales y visuales de refactor-laravel13-php84 al actualizar la plataforma.

#### Scenario: Resolución
- **WHEN** Composer actualiza el framework
- **THEN** el bloqueo instala Laravel 12 en PHP 8.4 sin ignorar requisitos

#### Scenario: Regresión
- **WHEN** se reproducen los escenarios de Laravel 11
- **THEN** se mantienen respuestas, redirecciones, validación de ficheros, fechas y aislamiento de datos
