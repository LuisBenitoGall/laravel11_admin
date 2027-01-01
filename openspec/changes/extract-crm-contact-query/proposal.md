## Why
14.1.I.3 de refactor-laravel13-php84. La consulta de contactos mezcla selección, agrupación, filtros y orden en el controlador.
## What Changes
Extraer la consulta común de contactos y leads con pruebas de equivalencia.
## Impact
CrmContactController y servicios CRM. Sin cambios de rutas, permisos, interfaz, esquema ni importación.