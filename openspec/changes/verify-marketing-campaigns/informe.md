# Fase 9.3.6 · Campañas y listas

Base da102aff, Laravel 13.49, PHP 8.4.27. Comprobaciones sobre copia local sin archivo de entorno ni caché de configuración, con datos sintéticos. Sin despliegue, cambios de esquema, comunicaciones reales ni modificaciones de React o rutas.

## Resultados

SQLite en memoria y MySQL aislado completaron cada uno 222 pruebas y 1.477 aserciones sin errores. El servidor de pruebas se cerró. Se comprobó por hash la coincidencia de los cinco archivos modificados y la prueba nueva con la copia aislada.

- MarketingCampaignTest añade ocho casos. El ciclo de campaña cubre alta, listado, edición, cambio de estado, baja lógica y cambio de empresa. Las pruebas de referencias comprueban responsables desvinculados y centros ajenos. Las de asociación cubren búsqueda, duplicados, retirada, restauración y vínculos históricos inconsistentes.
- El ciclo de listas incluye creación, detalle, edición, estado, baja y rechazo de orígenes ajenos. Se comprueba que un usuario global con consentimiento pueda incorporarse, que se rechacen duplicados y que el contador se actualice al quitar al último miembro. La exportación y tabla ya no duplican a un miembro con varias empresas. Se conserva la agregación de MySQL y se usa una expresión compatible con el SQLite de pruebas.
- La prueba de permisos comprueba denegaciones de escritura. Dos solicitudes consecutivas de exportación con estado pendiente encolan un único trabajo simulado. No se ha comprobado concurrencia. BrevoMarketingListExportTest cubre las respuestas simuladas del proveedor, incluidos errores y sincronización. MarketingListsIndexCreatedAtTest conserva las pruebas de fechas y aislamiento.
- En Chrome local se comprobaron nombres sintéticos, cuatro respuestas HTTP 200 y ausencia de errores JavaScript tras reintentar el primer acceso por tiempo de espera. Capturas previas al ajuste final de bajas de responsables, cubierto por pruebas HTTP de ambos formularios. [Campañas](campanas.png), [edición](editar-campana.png), [listas](listas.png) y [edición de lista](editar-lista.png).
- Para reproducir en una copia de pruebas aislada, ejecutar vendor/bin/phpunit --filter Marketing y la suite completa en cada motor, con correo de prueba, sin red externa y sin trabajadores de cola reales. No se recompiló el frontend porque no cambió.

## Decisiones y límites

- Los participantes se buscan en el maestro global. Esto es independiente de la pertenencia exigida al responsable de campaña. Las filas de miembros solo muestran afiliación y cuentas CRM del contexto activo.
- Se conserva el acceso actual. Gestión de miembros, exportación Brevo, vista rápida de listas y algunas consultas auxiliares carecen de permiso específico en la ruta. La actualización de campañas combina marketing-campaigns.edit en ruta y marketing-campaigns.update en la solicitud.
- La ruta marketing-campaigns.show no tiene método y no se habilitó. Sigue ausente MarketingController para marketing.index. No se han dado por válidas esas pantallas.
- El alta comprueba canReceiveMarketingEmails. Si se retira el consentimiento después, syncListMembers comprueba estado y correo pero no vuelve a validar accept_emails. Por decisión del responsable se documenta sin cambiar la sincronización. Un usuario que haya retirado el consentimiento podría seguir incluido en Brevo. No se comprobó ninguna cuenta real.
- Las correcciones operan sobre nuevas escrituras y consultas. No se modificaron datos históricos ni se recalcularon contadores de forma masiva.
