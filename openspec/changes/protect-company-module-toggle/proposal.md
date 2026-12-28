## Why
La auditoría audit-phase-ten detectó que el POST para modificar módulos no exigía el permiso del listado. Fase 11.4 de refactor-laravel13-php84.

## What Changes
Exigir company-modules.index en company-modules.toggle. Sustituye la decisión de 10.11 de conservar la diferencia de permiso. Mantener el tratamiento de nivel y estado.

## Impact
Solo autorización del POST, pruebas y documentación. Se mantienen URL, sesión, esquema, interfaz y efectos de solicitudes autorizadas.
