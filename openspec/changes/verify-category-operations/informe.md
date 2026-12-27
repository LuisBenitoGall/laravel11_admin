# Fase 10.9 · Categorías, traducciones y vínculos

Cambio de refactor-laravel13-php84 sobre dd610d4b. Se conservan las rutas, interfaz, esquema y permisos. Sin recodificar textos históricos ni reparar vínculos existentes.

## Evidencia por escenario

En una copia aislada con PHP 8.4 y comunicaciones externas bloqueadas, ejecutar php vendor/bin/phpunit --filter CategoryOperationsTest y después php vendor/bin/phpunit. Usar SQLite :memory: y una instancia exclusiva de MySQL con datos sintéticos.

- test_index_create_and_siblings comprueba listado, formulario y filtros de hermanos entre empresas y módulos.
- test_bulk, test_product_and_project y test_users_index verifican los contratos incompletos descritos abajo y los permisos de las rutas que los exigen.
- test_translations_require, test_translation_array y test_missing_or_invalid cubren permisos, empresa, módulo, Unicode, reemplazo y vaciado. Sin el campo se sobrescribía el texto. Ahora se requiere un array presente, incluido el vacío, y se almacena como JSON explícito.
- test_component_aliases y test_user_assignments verifican el formato del componente, repetición sin duplicar, retirada y separación al cambiar de empresa.
- test_mixed_batches comprueba varios destinos y categorías activas, inactivas, ajenas y de otro módulo. Se procesa solo la parte válida.
- test_inconsistent_link reproduce la exposición de una categoría ajena mediante un vínculo local incoherente. Identificadores y detalles se filtran ahora por la empresa de ambas tablas.

## Límites conservados por decisión del responsable

- El asignador admite tipos e identificadores sin comprobar la existencia o pertenencia del destino. No exige permiso específico adicional. Las categorías y el vínculo se filtran por empresa, lo que no garantiza la validez del destino.
- No se pueden retirar vínculos con categorías inactivas hasta reactivarlas. Una petición mixta puede procesarse parcialmente.
- categories.bulk comprueba manage-bulk y devuelve 204 sin ejecutar acciones. Los accesos de productos y proyectos y el listado del entorno users muestran sectores. El árbol users sí muestra categorías de usuarios. No se implementó categorización específica de productos ni proyectos.
- Sin pruebas visuales de navegador ni acceso a producción.

## Regresión

- 11 pruebas específicas y 156 aserciones. Dos fallos reproducidos antes del ajuste.
- SQLite con observador de rutas, 358 de 359 superadas y 4.807 aserciones. Omitida la prueba de notas históricas por la nulabilidad del esquema.
- MySQL 8.4.3 desechable, 359 de 359 superadas y 4.827 aserciones. Cierre verificado.
- Inventario de rutas sin diferencias. cobertura.tsv compara las 112 rutas con solo 401 de la fase anterior con 1.319 peticiones de la suite. Se incorporan 10 rutas autenticadas, incluidas cuatro de método distinto de GET. Quedan 102 con solo 401, incluidas 33 de método distinto de GET.
