## Why
La fase 9.3.7 de refactor-laravel13-php84 debe preservar la agenda y evitar que una sincronización modifique otra empresa o agenda.

## What Changes
Unificar permisos de eventos con las rutas, comprobar compartición y limitar sincronización a propietarios y editores. Avisar de colisiones sin cambiar el esquema.

## Capabilities
### New Capabilities
- `schedule-regression`: Verificación del calendario y de la integración simulada.
### Modified Capabilities
Se mantienen las reglas de fechas y el criterio de última modificación.

## Impact
Políticas, solicitudes, servicios, panel de agenda, traducciones y pruebas. Sin conexiones reales.
