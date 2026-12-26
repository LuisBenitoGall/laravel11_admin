## Why
La fase 10.1 de refactor-laravel13-php84 debe acreditar el aislamiento de centros de coste en rutas y asignaciones.
## What Changes
Verificar listado, exportación, alta, edición, estado y borrado en dos empresas. Asegurar la pertenencia de los centros vinculados desde usuarios y cuentas CRM antes de escribir.
## Capabilities
### New Capabilities
- `cost-center-isolation`: propiedad de los centros de coste en el panel.
## Impact
Pruebas, validación de referencias y consultas del panel. Sin cambios en esquema, permisos, aspecto ni operaciones de importación.
