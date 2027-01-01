## Why
14.1.I.7.2 de refactor-laravel13-php84. UserNotes mezcla el listado con las acciones y puede conservar filas de otra consulta al cambiar de contexto.
## What Changes
Extraer la lectura y aplicar las reglas de concurrencia y paginación acordadas en I.7.1 al listado de usuarios. Verificar por separado el contrato de las notas históricas.
## Impact
UserNotes y pruebas de lista. Sin cambios de servidor, permisos, acciones, recordatorios, estilos ni datos.