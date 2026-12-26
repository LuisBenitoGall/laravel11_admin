## Why
La regresión 10.2 de refactor-laravel13-php84 reproduce HTTP 500 al guardar una cuenta bancaria sin marcarla como principal. El responsable autorizó corregirlo por separado.
## What Changes
Usar los datos validados disponibles en la transacción para distinguir la omisión de featured de su desactivación explícita.
## Capabilities
### New Capabilities
- `bank-account-update`: guardado de cuenta bancaria.
## Impact
Actualización del controlador bancario y prueba específica, sin modificar permisos ni esquema.
