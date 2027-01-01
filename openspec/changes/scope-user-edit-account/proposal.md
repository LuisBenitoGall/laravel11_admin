## Why
14.1.I.5 de refactor-laravel13-php84. Impedir que una relación histórica incoherente muestre una cuenta de otra empresa al editar usuarios.
## What Changes
Comprobar empresa de cuenta y contacto tanto al resolver from_account como al usar la cuenta por defecto. Ocultar el ID incoherente en la respuesta sin modificar la base.
## Impact
Edición de usuarios. Sin cambios de rutas, esquema ni interfaz.
