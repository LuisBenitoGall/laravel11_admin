## Why
14.1.I.5 de refactor-laravel13-php84. Separar consultas y presentación de UserController edit después de scope-user-edit-account.
## What Changes
Conservar el control de permisos y roles en el controlador y delegar la preparación de datos de Inertia. Excluir las escrituras y envíos.
## Impact
Edición de usuarios. Sin cambios de rutas, esquema ni interfaz.
