## Why
La fase 10.10 de refactor-laravel13-php84 aborda las ocho rutas de tipos de movimiento de stock que solo tenían peticiones anónimas. El formulario y la tabla no comparten códigos de signo y el alta usa una columna inexistente.
## What Changes
Caracterizar el catálogo, sus formularios, filtros, controles de acceso, edición y bajas. Reconciliar los contratos confirmados sin ampliar la gestión de inventario.
## Capabilities
- stock-movements
## Impact
Catálogo de configuración de stocks. Sin cambios de rutas, dependencias, esquema o interfaz.
Corregir slug, estado del alta, campo basic inexistente y normalización de siglas. Mantener el reemplazo completo en edición.
