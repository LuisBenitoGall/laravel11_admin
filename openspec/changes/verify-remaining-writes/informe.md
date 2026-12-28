# Fase 10.14 · Rutas de escritura pendientes

Base f7cca328 en refactor_laravel13. Cambio vinculado a refactor-laravel13-php84. Solo se añaden pruebas y documentación. El comportamiento comprobado coincide con las decisiones anteriores.

## Selección de miembros desde contactos

El selector CRM envía users.id. La ruta marketing-list-users.store-from-contacts utiliza la lista de la URL y el maestro global. Como se acordó en verify-marketing-campaigns, el acceso conserva los controles comunes de administración y empresa sin permiso específico adicional.

- test_mixed_selection_adds_only_new_eligible_global_users_without_sending comprueba el rechazo de una selección sin elegibles, la admisión parcial, la autoría, el recuento y la repetición sin duplicados. Se excluyen usuarios sin consentimiento, inactivos, eliminados o con correo vacío.
- test_super_admin_must_switch_company_before_adding_members comprueba 403 con una lista ajena pese al identificador enviado en el cuerpo y el éxito al cambiar la empresa activa.
- test_invalid_selections_do_not_add_partial_members comprueba 422 para selección vacía, repetidos, tipos inválidos y usuarios inexistentes.
- test_count_failure_rolls_back_inserted_members lanza una excepción de prueba tras ejecutar la actualización del contador. La redirección de error deja la lista y los vínculos en su estado inicial.

## Reenvío de verificación

- test_resend_uses_authenticated_account_only comprueba que verification.send notifica únicamente al usuario autenticado aunque el cuerpo indique otra cuenta. El envío no marca la cuenta como verificada.
- test_verified_account_returns_to_dashboard_without_notification confirma la redirección sin notificación.
- test_resend_limit_is_per_account_and_resets_after_one_minute verifica seis solicitudes, respuesta 429 en el séptimo intento y a los 59 segundos, independencia entre cuentas y desbloqueo a los 60 segundos.

## Evidencia reproducible

En una copia desechable de Laravel 13 con PHP 8.4, sin entorno ni configuración cacheada del proyecto, comprobar entorno testing, conexión aislada, caché y sesión en memoria, correo simulado y red externa bloqueada. Ejecutar php vendor/bin/phpunit --filter RemainingWriteRoutesTest y luego php vendor/bin/phpunit por motor.

- SQLite en memoria. 7 pruebas específicas con 96 aserciones. Suite de 405 pruebas con 404 superadas, una omisión conocida en ContactDataTest y 5602 aserciones.
- MySQL 8.4. 405 pruebas superadas y 5622 aserciones. Se comprobó el directorio desechable y el cierre del servidor y puerto.
- cobertura.tsv compara las 37 rutas pendientes de 10.13 mediante método, plantilla y estado de 1582 solicitudes de la suite SQLite. Los dos POST alcanzan redirecciones comprobadas mediante efectos y mensajes. Quedan 35 rutas GET o HEAD solo con 401. El inventario mide respuestas observadas y no garantiza todas las combinaciones de acceso.
- Las notificaciones se interceptaron y se verificó la ausencia de entregas de correo, trabajos en cola y solicitudes HTTP externas. No se probó la entrega real, la interfaz en navegador ni la concurrencia. Sin operaciones sobre producción.
