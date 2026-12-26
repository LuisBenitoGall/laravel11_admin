# 10.1 · Aislamiento de centros de coste

Base local c6f06f98 en refactor_laravel13. Los nueve archivos de la fase 9.5.5 permanecían preparados en el índice. La revisión de [9.5.3](../review-route-coverage/informe.md) pedía comprobar los accesos por ID.

## Hallazgos y cambios

- El middleware EnsureCurrentCompany ya contrasta company_id y los modelos registrados en CompanyResource. Incluye CostCenter y actúa también para Super Admin. La exportación comprueba la empresa explícita y su clave incluye empresa y usuario. No se duplican estas comprobaciones en el controlador.
- La ruta de listado aceptaba texto como identificador de empresa. Las pruebas iniciales obtuvieron 403 en el alta local sin parámetro. Se exige un segmento numérico cuando está presente. Se conservan nombres, métodos y plantillas de URL. Alta y exportación sin parámetro llegan a su propia acción.
- Los formularios de usuario y cuenta CRM aceptaban centros de otra empresa. Las pruebas iniciales recibieron una redirección de guardado donde correspondía un error de validación. Ahora se valida la pertenencia a la empresa activa y se excluyen bajas lógicas antes de modificar las fichas. Para usuarios se admiten identificadores enteros en lista sin duplicados. Omitir el campo conserva la selección y una lista explícita vacía borra solo los vínculos de la empresa activa. La ficha de empresa sin cuenta CRM no asigna centros.
- La edición del usuario solo recupera vínculos cuyo centro corresponde a la empresa. En contactos se contrastan tanto la empresa del vínculo como la del centro. La leyenda consulta el nombre en la empresa activa en vez de usar la caché global de siete días. Si no se encuentra, conserva como texto el identificador que envió el cliente. Se realiza una consulta acotada al aplicar el filtro.
- Las solicitudes de campañas ya validaban centro, empresa y baja lógica. Se conservan las comprobaciones en MarketingCampaignTest.

## Evidencias en CostCenterCoverageTest

| Caso | Verificación |
|---|---|
| Alta, edición y actualización | Una empresa manipulada en el envío no altera el destino del alta. Guardado válido, falta de permiso y validación de datos |
| Rutas y exportación | Usuario ordinario con permisos y Super Admin vinculados a dos empresas. Listado, alta, exportación, edición, cambio de estado y borrado. Se deniega la empresa ajena. Tras seleccionar la segunda por companies.select cambian el resultado de la misma URL de exportación y el acceso al centro |
| Relación histórica incoherente | El filtro de contactos no devuelve el usuario por un vínculo de otra empresa ni muestra el nombre ajeno. La selección local funciona |
| Asignación de usuario | Ambos roles. Se rechazan listas con un centro ajeno o de baja sin guardar el nombre ni reemplazar vínculos. La desasignación explícita conserva la segunda empresa |
| Cuenta CRM | Super Admin. Se guarda el centro propio y se rechazan centros ajenos o de baja sin modificar la ficha compartida |

Repetir exclusivamente con la configuración de pruebas verificada y motores desechables mediante `php vendor/bin/phpunit --do-not-cache-result --filter CostCenterCoverageTest`, después sin filtro. Para la prueba con cachés usar RouteContractsTest, AdminRouteCoverageTest, CostCenterCoverageTest y AuxiliaryRouteCoverageTest. El ensayo local bloqueó correo y conexiones externas. Se verificaron los hashes de los siete archivos PHP frente a la copia y su sintaxis.

## Límites

No se modificaron datos históricos, comandos de importación, esquema, roles ni componentes React. Los enlaces de clientes y proveedores no otorgan acceso a centros de otra empresa. No se cambió su presentación ni se repitió la prueba de navegador. La prueba de lista vacía cubre una petición explícita al backend. El formulario actual omite los arrays vacíos al construir FormData. Revisar por separado si se decide cambiar esa interacción.

## Resultados

- PHP 8.4.27 y Laravel 13.49.0. Prueba específica en SQLite con 9 casos y 208 aserciones.
- Suite completa en SQLite en memoria y MySQL desechable con 270 pruebas y 3.240 aserciones en cada motor. Cierre del puerto de pruebas confirmado.
- Con cachés de configuración, eventos, rutas y vistas, 16 pruebas y 1.373 aserciones correctas. Las 487 rutas conservan método, URI, nombre, acción y middleware. Se retiraron las cachés temporales.
