## Context
Fase 9.3.3 de refactor-laravel13-php84 sobre 25f4a3f6. En clientes la empresa activa es provider_id. En proveedores es customer_id. El mismo par puede tener las dos relaciones.

## Goals / Non-Goals
Respetar los datos compartidos, el lado elegido y los permisos aprobados. Conservar el formulario, las rutas incompletas y las dos vías de alta. No cambiar el modelo de identidad ni las reglas de importación.

## Decisions
- Customer/Edit.jsx y Provider/Edit.jsx montan CompanyInfoTab y CompanyFormEdit. El formulario envía POST con _method PUT a companies.update. Los dos handleSubmit antiguos no están conectados a ese formulario. CompanyUpdateRequest normaliza el texto false que genera FormData al no existir cuenta. Se exigen companies.update y el permiso específico del lado solicitado.
- La ficha compartida debe tener un vínculo comercial vigente en la dirección solicitada. La edición directa de empresa sin contraparte ni cuenta CRM requiere la empresa activa. Una cuenta CRM debe pertenecer a la empresa activa y estar vinculada a la ficha. La transacción comprueba y bloquea los registros antes de guardar. Se mantiene la proyección de campos del maestro para sincronizar la cuenta vinculada. La edición directa del modelo CRM conserva su bloqueo fiscal.
- Buscar la relación antes de cargar usuarios en ambas pantallas de edición. La baja comprueba el lado del vínculo y solo elimina esa relación mediante borrado lógico. La creación de contactos desde cada ficha comprueba el sentido del vínculo. La validación de cuenta para crear o vincular usuarios excluye cuentas ajenas y eliminadas.
- Las exportaciones consultan datos actuales. Antes, una baja podía seguir apareciendo durante cinco minutos. Se conservan las cachés auxiliares de catálogos y los filtros de consulta.

## Risks / Trade-offs
Medir las exportaciones grandes en la fase de rendimiento. Las pruebas de duplicados cubren envíos secuenciales. No certifican altas concurrentes. La comprobación de formularios reproduce peticiones HTTP y propiedades de Inertia, sin comparar píxeles ni simular cada clic.

## Migration Plan
Usar solo copias con datos sintéticos, notificaciones simuladas y comunicaciones externas bloqueadas. Ejecutar vendor/bin/phpunit en SQLite en memoria y MySQL aislado. No se requieren cambios de esquema ni de bloqueos. Para comparar, reconstruir 25f4a3f6 en otra copia. Esa referencia conserva las incidencias originales.
