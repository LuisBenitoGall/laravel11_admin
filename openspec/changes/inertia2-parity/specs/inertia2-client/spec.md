## ADDED Requirements

### Requirement: Inertia 2 con React 18
El CRM SHALL conservar los contratos funcionales y visuales de refactor-laravel13-php84 al actualizar la plataforma.

#### Scenario: Carga inicial
- **WHEN** se abre el acceso con o sin marcado previo
- **THEN** el formulario aparece sin errores de hidratación

#### Scenario: Sesión
- **WHEN** se inicia sesión y se navega por el panel
- **THEN** el contexto, los datos compartidos y la navegación siguen disponibles

#### Scenario: Salida
- **WHEN** el usuario cierra sesión
- **THEN** no puede regresar a las vistas protegidas sin autenticación
