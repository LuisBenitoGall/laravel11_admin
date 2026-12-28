## Why
La fase 10.9 (verify-category-operations) identificó que el asignador no valida el destino ni exige permisos específicos de ficha. Fase 11.3 de refactor-laravel13-php84.

## What Changes
Caracterizar el contrato observado mediante pruebas y documentar las decisiones. Por indicación expresa se aplaza el rechazo de lotes con destinos inválidos.

## Impact
Solo pruebas y documentación. Sin cambios en aplicación, interfaz, esquema, rutas ni permisos.
