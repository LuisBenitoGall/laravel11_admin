## Why
La auditoría 14.1 detectó que banks.filtered-data reutiliza resultados cinco minutos aunque el listado ya refleje cambios del catálogo global.
## What Changes
En 14.1.E de refactor-laravel13-php84 consultar los datos actuales en cada exportación con la consulta compartida del listado.
## Impact
Solo BankController y pruebas. Sin invalidar otras cachés ni modificar importaciones, permisos, interfaz, esquema o datos históricos.
