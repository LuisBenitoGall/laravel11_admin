## Why
La auditoría 14.1 de refactor-laravel13-php84 detectó que el guardado manual puede borrar identificadores y que el control de duplicados difiere del índice único.
## What Changes
En 14.1.C normalizar y validar antes de guardar. Evitar el truncamiento de entradas con separadores en React y conservar los valores omitidos.
## Impact
Altas y ediciones manuales del catálogo global de bancos. Sin cambios en cuentas bancarias, permisos, importación, esquema ni datos históricos.
