# 13.1 · Consentimiento y entrega de listas

Base a651c987 en refactor_laravel13. Esta decisión sustituye para las nuevas exportaciones la [caracterización de 11.5](../protect-brevo-sync/informe.md). Se mantienen permisos, empresa activa, maestro global, vínculos locales e interfaz. No se modifican las migraciones.

## Resultado

- Tras leer por completo los contactos remotos se evalúa canReceiveMarketingEmails. Si se retiró el consentimiento, se omite el alta o actualización y se retira la dirección únicamente de la lista sincronizada si estaba presente. No se borra el contacto global ni se modifican otras listas. Se conserva el bloqueo de escrituras ante una lectura incompleta. La retirada se aplica en la siguiente sincronización de cada lista, no de forma instantánea.
- La preparación fallida interrumpe el trabajo. Una lectura de lista ilegible, una creación sin identificador o un error al renombrar no pueden quedar ocultos por la sincronización de miembros. El estado pendiente de la exportación se conserva durante las operaciones remotas hasta obtener el resultado.
- El controlador bloquea la fila de la empresa activa durante el despacho. El cambio de estado y la inserción en jobs comparten transacción. Si el despacho falla se revierte el estado y se usa el aviso existente. Una petición repetida ya pendiente no crea otra entrega.
- La conexión y cola brevo tienen reserva de 3900 segundos y un intento. Se conserva la recuperación manual. Es necesario configurar el [consumidor dedicado](consumidor.md) antes de activar la entrega. No se cambió la reserva de ninguna cola existente.

## Evidencia reproducible

Copia aislada con 1116 archivos coincidentes, Laravel 13.49.0 y PHP 8.4.27. Entorno testing verificado sin configuración cacheada, HTTP simulado, red externa bloqueada, correo en memoria y almacenamiento de pruebas. Repetir en SQLite en memoria y MySQL desechable siguiendo el [protocolo de rama](../stabilize-crm-release/regresion.md). No ejecutar en el entorno de trabajo con datos compartidos.

| Prueba | Resultado |
| --- | --- |
| Antes de corregir | Fallaron los tres casos de alta sin consentimiento, retirada remota y preparación fallida. |
| php vendor/bin/phpunit --do-not-cache-result --filter 'BrevoMarketingListExportTest\|MarketingCampaignTest' | 38 pruebas y 282 aserciones correctas en SQLite. |
| PHPUnit completo sin filtros en SQLite | 464 aprobadas, 7103 aserciones. Omitida la prueba de notas históricas con empresa nula por el esquema SQLite. |
| PHPUnit completo sin filtros en MySQL 8.4.3 | 465 aprobadas y 7123 aserciones. Instancia privada cerrada. |
| Consumidor Laravel de una sola entrega | Una prueba adicional, 22 aserciones correctas. Solo SQLite en memoria y proveedor simulado. |

En BrevoMarketingListExportTest, los dos casos de retirada comprueban ausencia y presencia remota, incluida revocación durante la lectura. Los de preparación comprueban 503, ausencia de identificador y fallo de renombrado. El caso test_manual_export_has_one_reserved_delivery_and_can_be_repeated_after_error avanza el reloj 3601 segundos sin permitir una segunda reserva, comprueba el fallo y repite desde la ruta hasta ok. El de despacho fallido verifica ausencia de trabajo huérfano. Se conserva la prueba de estado parcial y repetición de 12.4.

Para el ensayo adicional se copió la clase de prueba fuera de la suite y se sustituyó el segundo fire directo por una invocación interna de Artisan queue:work brevo --queue=brevo --tries=1 --timeout=3600 --sleep=0 --once. Se verificaron previamente controlador database, conexión de aplicación y SQLite en memoria para conservar los dobles HTTP en el mismo proceso. No se mantuvo ningún consumidor activo.

Estas pruebas no simulan concurrencia de dos servidores, una espera real de una hora ni la gestión de señales del supervisor. No hubo conexión real con Brevo, despliegue ni sincronización de datos existentes. La regresión de backend de esta fase no sustituye la aceptación integral de la rama de 13.6.1.
