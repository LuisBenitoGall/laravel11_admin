# Fase 9.2 de refactor-laravel13-php84

Referencia ed09c938. El alcance es compatibilidad de carga y diagnóstico. No se activan funcionalidades pendientes.

## Carga de clases

Se movió CrmContactMessageController.php de app/Http/Controllers/Admin a app/Http/Controllers y CrmAccountPolicy.php de app/Policies a app/Policies/Crm. Los identificadores de contenido de Git coinciden con los anteriores. Se conservaron los nombres de clase. El controlador sigue vacío. La política aún apunta a App\Models\Crm\CrmAccount, mientras que el modelo de la aplicación es App\Models\CrmAccount. No se registró la política ni se cambió su criterio de pertenencia. Antes de activarla haría falta revisar empresa activa y permisos.

En la raíz y la copia se ejecutó `composer --no-scripts --no-plugins dump-autoload --optimize --strict-psr`. Ambas clases se cargaron con class_exists y se contabilizaron 10 899 clases sin avisos PSR-4. En la copia, Gate::getPolicyFor sobre el modelo real devolvió null antes y después.

## Inventario de rutas

Se recorrió la colección del router en las copias aisladas de Laravel 11 y 13 sin despachar solicitudes. Se comprobó existencia de clase y método público mediante reflexión, usando __invoke para los controladores invocables. Se omitieron cierres. La comparación entre versiones normalizó los dos nombres autorizados en la fase 8. Antes y después de los movimientos en Laravel 13 coincidió la huella SHA-256 de la lista ordenada por registro de métodos HTTP, URI, nombre, acción y middleware de las 486 rutas.

[rutas.tsv](rutas.tsv) recoge 67 destinos pendientes en ambas versiones. Hay 62 GET/HEAD, 3 DELETE y 2 PUT. Falta MarketingController y en otras 66 rutas falta el método de destino. Las cifras no equivalen a fallos observados por usuarios. No se invocaron acciones de escritura.

- La búsqueda de llamadas literales a route en JS y JSX excluyendo ziggy.js encontró customers.update y providers.update en los respectivos Edit.jsx. Las funciones handleSubmit construyen PUT pero no se hallaron invocaciones de esas funciones en esos archivos. Priorizar en fase 9.3 la verificación del guardado real de clientes y proveedores con datos sintéticos.
- Las llamadas dinámicas, los menús configurados en base de datos y los enlaces externos requieren pruebas por separado. Una celda sin referencia literal no acredita que una ruta esté en desuso.
- Mantener las rutas de Marketing, formulario de selección de empresa y firma de vínculo. Ninguna ausencia se corrigió inventando lógica.

## Activos y desarrollo

Se revisaron las siete advertencias de la compilación anterior. El logotipo /img/logo/logo-rft-landscape.jpg existe y está versionado en public. No se encontraron en public o resources los fondos sidebar/img-1.jpg a img-4.jpg, modal-bg.png ni flags/us.svg en las rutas requeridas. Revisar uso efectivo en navegador y recuperar originales si procede. No se sustituyeron imágenes ni se silenciaron advertencias. Sin cambios en cliente o SSR en esta fase.

La simulación de Composer para laravel-lang/* con dependencias amplias proponía una instalación, 45 actualizaciones y tres retiradas. No eliminaba los cinco paquetes abandonados de desarrollo. Se descartó esa actualización por su alcance y se conservaron los bloqueos. Evaluar la cadena de traducciones en un cambio independiente sin sobrescribir traducciones del CRM.

## Reversión

Para revertir el cambio de carga en una copia, restaurar ambas rutas originales desde ed09c938 y regenerar el autoload. Reaparecerán los dos avisos previos. No requiere cambios de datos.

## Regresión

Con el autoload regenerado, PHPUnit completó 141 pruebas y 705 aserciones por motor en SQLite en memoria y MySQL aislado. El servidor de pruebas se detuvo al terminar.
