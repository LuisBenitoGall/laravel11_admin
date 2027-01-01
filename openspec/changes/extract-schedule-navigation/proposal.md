## Why
14.1.I.6.3 de refactor-laravel13-php84. La cabecera de Agenda duplica el estado de FullCalendar y muestra un día de más en Semana y Lista.
## What Changes
Extraer navegación y formato, y mostrar el último día visible sin alterar la consulta de eventos.
## Impact
Schedule/Index y componentes locales. Permanecen la interfaz, permisos, selección, filtros y sincronización.