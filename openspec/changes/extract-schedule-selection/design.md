## Decisions
1. I.6.1. Selección de agendas, persistencia y carga de eventos por rango.
2. I.6.2. Menú y modales de agendas, usuarios autorizados y eventos. Probar acciones por rol y cierre y recarga.
3. I.6.3. Navegación y fechas del calendario. Probar mes, semana, día y lista en los idiomas disponibles.
4. I.6.4. Estado y sincronización de Google con servicio simulado, desconexión y fallos parciales. Repetir regresión de agenda.

## Risks
Evitar remontar FullCalendar o cambiar su vista al modificar la selección. Los permisos siguen en servidor. Caracterizar primero con la página real y servicios simulados. Sin conexión real con Google.
Correcciones autorizadas tras caracterizar la página inicial. Vincular la preferencia al contexto y cruzarla con agendas visibles. Invalidar la carga anterior al cambiar el contexto, rango o selección y al desmontar. Conservar recarga por guardado y sincronización.
