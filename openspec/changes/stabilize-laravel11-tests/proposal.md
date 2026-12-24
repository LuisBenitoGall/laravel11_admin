## Why
La referencia de refactor-laravel13-php84 incluye pruebas que no alcanzan el flujo previsto por falta de datos o por referencias antiguas.

## What Changes
Alinear fábricas, usuarios de panel y rutas con los contratos existentes. Corregir redirecciones a la ruta registrada. Conservar los casos de denegación.

## Capabilities
### New Capabilities
- `crm-test-fixtures`: preparación de escenarios reproducibles en ambos motores.

### Modified Capabilities
Ninguna.

## Impact
Fábricas, pruebas y referencias de rutas. No modificar la base real, la interfaz ni las funcionalidades incompletas.
