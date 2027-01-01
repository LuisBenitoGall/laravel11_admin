## Decisions
FullCalendar comunica la vista y el rango por datesSet. El título del mes usa el mes principal, el de día la fecha local y los de Semana y Lista restan un día natural al límite exclusivo. Eliminar las tres esperas de 100 ms y el estado de vista duplicado. Mantener el rango completo para el servidor.
## Risks
Probar límites de mes y año, año bisiesto y horario de verano en Europe/Madrid con FullCalendar real y transporte simulado. Comprobar navegación y selección en es, ca y en.
La prueba de referencia mostró 26/2 - 04/03/2024 para la semana que acaba el 3. Se autoriza corregir el título y usar los recursos de FullCalendar para los controles incompletos sin modificar los catálogos del CRM.
