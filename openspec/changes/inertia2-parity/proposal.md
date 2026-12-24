## Why
La fase 7 de refactor-laravel13-php84 requiere un adaptador compatible con Laravel 13. Hay 17 importaciones de la biblioteca antigua.

## What Changes
Actualizar ambos adaptadores a 2.x y usar el router del adaptador React. Mantener React, Bootstrap y el aspecto actual.

## Capabilities
### New Capabilities
- `inertia2-client`: Inertia 2 con React 18.

### Modified Capabilities
Ninguna. Se conservan los contratos existentes.

## Impact
Probar recargas parciales asíncronas, idioma, salida y rutas del panel. Validar compilaciones cliente y SSR en la copia de Laravel 12.
