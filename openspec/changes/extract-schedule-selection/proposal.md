## Why
14.1.I.6.1 de refactor-laravel13-php84. La página de agendas combina preferencias, consultas por rango y controles del calendario.
## What Changes
Extraer la selección y la consulta de eventos con pruebas de componente y de permisos.
## Impact
Schedule/Index y hooks locales. Mantener el contrato HTTP, las vistas de FullCalendar, los botones y las claves de almacenamiento existentes.