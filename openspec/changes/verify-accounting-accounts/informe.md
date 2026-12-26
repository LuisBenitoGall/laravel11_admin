# Fase 10.5 · Cuentas contables

Cambio de refactor-laravel13-php84 sobre 0ccac878. Se priorizaron las seis escrituras del plan contable y sus cinco consultas. Sin cambios en rutas, permisos, interfaz ni esquema.

## Evidencia HTTP y persistencia

En una copia aislada con PHP 8.4, datos sintéticos, red externa bloqueada y base desechable, ejecutar php vendor/bin/phpunit --filter AccountingOperationsTest y después php vendor/bin/phpunit. Usar SQLite :memory: y una instancia exclusiva de MySQL para la regresión.

- test_manual_codes y test_update_only. Se reprodujeron dos HTTP 500. Tras corregirlos, un código existente en otra empresa se admite y el duplicado local se rechaza. Se verifica la jerarquía, el nombre, estado explícito y omitido tanto activo como inactivo, errores de validación y conservación de código y empresa.
- test_local_list y test_invalid_parents. Listado, alta, edición, selección de agrupadoras activas locales, exclusión de padres ajenos y no agrupadores, estado y baja lógica.
- test_permissions. Rechazo de operaciones sin permiso y protección de datos ajenos incluso con Super Admin vinculado a ambas empresas.
- test_customer_and_supplier. Antes se aceptaba un vínculo CRM ajeno con 302. Ahora se rechaza con 422 en JSON sin crear ni cuenta ni uso. Se comprueba también el alta válida local.
- test_iva_profile. Generación individual y masiva repetida, exclusión de tipos inactivos y un uso por lado. Al simular un vínculo incoherente se devolvían dos filas en lugar de una. La consulta ahora excluye la cuenta ajena sin reparar datos históricos.

## Resultados

- Siete casos específicos y 125 aserciones superados en SQLite.
- SQLite con observador de rutas, 304 superadas de 305 y 3.923 aserciones. Se omite la prueba de notas históricas por la nulabilidad del esquema.
- MySQL desechable, 305 de 305 y 3.943 aserciones. Cierre verificado.
- Inventario de rutas sin diferencias. cobertura.tsv compara las 207 rutas con solo 401 de la fase anterior con 1.030 peticiones de la suite. Once alcanzan 200 o 302. Quedan 196 con solo 401, incluidas 76 escrituras. La medición por estados no acredita todas las variantes funcionales.

## Límites

Sin prueba visual de navegador ni validación de concurrencia. No se modifican los catálogos globales, el asistente por niveles ni los perfiles de banco y caja. La edición React contiene una referencia a accounts.delete distinta de accounting-accounts.destroy. Se comprobó la baja por HTTP, queda pendiente revisar la acción de la interfaz.
