## Why
En 14.1.B de refactor-laravel13-php84 el paginador usa una ruta inexistente y puede invertir el orden inicial de movimientos.
## What Changes
Usar stock-movements.index y conservar la consulta actual al avanzar y retroceder.
## Impact
Solo el listado de movimientos y pruebas aisladas. Sin cambios de rutas, permisos, consulta del catálogo global ni componentes compartidos.
