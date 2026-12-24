## ADDED Requirements

### Requirement: Compatibilidad del código heredado
El CRM SHALL conservar los contratos funcionales y visuales de refactor-laravel13-php84 al actualizar la plataforma.

#### Scenario: Carga
- **WHEN** Composer optimiza el autoload
- **THEN** ambas clases se cargan sin avisos PSR-4 y CrmAccount mantiene la misma resolución de políticas.

#### Scenario: Interfaz
- **WHEN** faltan imágenes o funciones originales
- **THEN** se documentan sin reemplazar activos ni implementar funciones pendientes.
