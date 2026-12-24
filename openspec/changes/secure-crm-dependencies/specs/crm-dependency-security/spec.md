## ADDED Requirements

### Requirement: Seguridad de dependencias del CRM
El CRM SHALL conservar los contratos funcionales y visuales de refactor-laravel13-php84 al actualizar la plataforma.

#### Scenario: Auditoría
- **WHEN** se actualizan los bloqueos
- **THEN** se comparan avisos completos y de producción y se documentan los restantes.

#### Scenario: Compatibilidad
- **WHEN** se reconstruye la candidata
- **THEN** las pruebas de ambos motores, cliente y SSR mantienen los contratos de referencia.
