# Fase 9.3.7 · Agenda y Google Calendar

Base 3d04f710 de refactor_laravel13. Laravel 13.49 y PHP 8.4.27. Sin cambios de esquema, rutas ni dependencias. Se comprobó por hash la coincidencia entre el código de la rama y el de la copia de pruebas.

## Evidencia

SQLite y MySQL aislados completaron cada uno 235 pruebas y 1.586 aserciones sin errores. El servidor MySQL de pruebas se cerró. Persisten siete avisos previos de recursos sin resolver en la compilación del cliente.

- ScheduleCalendarTest añade 13 pruebas con 109 aserciones. ScheduleEventValidationTest conserva los seis escenarios de fechas, duración mínima y día completo. Para repetir, utilizar vendor/bin/phpunit --filter Schedule y la suite completa en una copia de pruebas sin configuración compartida, con SQLite en memoria y después MySQL desechable.
- Se probaron alta, edición y baja de agenda, bloqueo de baja con eventos futuros, filtros por fechas y selección, autorización de editor y lector, retirada del último acceso y rechazo de vínculos de empresa dados de baja. Se conserva module_schedule junto con los permisos schedule-events.* del seeder.
- Se simularon Socialite y HTTP para probar el retorno de autorización, cambio de empresa y cuenta, estado, desconexión idempotente, importación, creación, cambios en ambos sentidos, fallo de lectura y baja con respuesta remota 404. La cuenta nueva no hereda la credencial de renovación de la anterior. Los fallos del servicio registran el estado HTTP en lugar del cuerpo del proveedor.
- La sincronización manual procesa agendas propias y compartidas como editor. No procesa agendas de solo lectura. Si falla la lectura, se evitan escrituras de esa agenda. Los identificadores reservados por otra agenda, empresa o baja lógica se omiten sin impedir otras importaciones válidas. El servidor responde HTTP 409 con incomplete y conserva last_synced_at. El panel muestra un aviso en español o inglés.
- Chrome local abrió la [agenda](agenda.png) con respuesta 200 y mostró el [aviso](aviso.png) con una respuesta 409 simulada. La prueba cerró el diálogo con su botón tras dos intentos con otros controles. Se retiró el último acceso mediante PUT, respuesta 303 y recarga 200. No hubo errores JavaScript en la ejecución final. La prueba de navegador no utilizó OAuth real.
- Se compilaron cliente y SSR en la copia y el proyecto. El servidor de prueba SSR respondió 200. No se conectaron cuentas reales, enviaron invitaciones ni ejecutaron tareas programadas.

## Límites

- La unicidad global del identificador se mantiene por decisión del responsable. Una colisión seguirá sin poder importarse mientras el identificador esté reservado. Las operaciones que sí se completan no se deshacen al aparecer el aviso.
- Las pruebas no certifican credenciales, cuotas o respuestas reales del proveedor ni cubren sincronizaciones simultáneas. Se conserva la consulta de una página por petición y no se añadió sincronización automática. La eliminación de un evento con agenda desvinculada ya no contacta con el calendario anterior.
- El retorno OAuth requiere la misma sesión, usuario y empresa que iniciaron el flujo. Una conexión iniciada antes del cambio deberá iniciarse de nuevo.
