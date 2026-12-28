## Why
La auditoría audit-phase-ten y verify-crm-accounts detectaron que PUT rechazaba al titular y DELETE permitía bajas ajenas con .own.

## What Changes
Fase 11.2 de refactor-laravel13-php84. Aplicar la titularidad por operación en servidor y controles React.

## Impact
Cuentas CRM de la empresa activa. Sin cambios de rutas, esquema ni permisos de conversión.
