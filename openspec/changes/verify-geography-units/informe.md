# Fase 10.7 · Geografía y unidades de medida

Cambio de refactor-laravel13-php84 sobre 3d962caf. Se mantienen los catálogos globales, las rutas, los permisos, el esquema y los formularios.

## Evidencia por escenario

En una copia aislada con PHP 8.4, comunicaciones externas bloqueadas y datos sintéticos, ejecutar php vendor/bin/phpunit --filter GeographyUnitTest y después php vendor/bin/phpunit. Utilizar SQLite :memory: y una instancia exclusiva de MySQL para la regresión.

- test_catalog_lifecycle verifica en los cuatro maestros altas, nombres obligatorios, edición, cambio de empresa, listado, exportación filtrada, cambio de estado y baja lógica. La edición de localidades devolvía 500 por falta de la importación de Str.
- test_access_rules comprueba permisos y ausencia de escrituras denegadas. Geografía requiere settings y unidades conserva el acceso por permisos sin ese módulo.
- test_exports_and_names comprueba que dos padres admiten homónimos. La segunda exportación devolvía datos del primer padre. Ahora la clave incluye tanto el identificador de ruta como los filtros.
- test_parent_may_be_inactive comprueba que los padres inactivos son válidos y los inexistentes o eliminados se rechazan al crear. Antes se admitían los eliminados.
- test_normalized_name y test_deleted_country verifican duplicados por slug, incluida la edición sin cambiar el nombre. La antigua redirección del modelo provocaba 500 al repetir altas. Los errores se asocian a name. Países incluye las bajas por el índice único global. Provincias y localidades usan el padre persistido al editar y excluyen las bajas.
- test_unit_symbol_length y test_unit_symbol_is_optional comprueban límite de cuatro caracteres, normalización a mayúsculas, símbolo vacío y omisión en edición. Se evita enviar null a la columna obligatoria.

## Resultados

- 18 casos nuevos en GeographyUnitTest. SQLite con observador de rutas, 335 de 336 pruebas superadas y 4.516 aserciones. Se omite la prueba de notas históricas por la nulabilidad del esquema.
- MySQL desechable, 336 de 336 superadas y 4.536 aserciones. Cierre verificado.
- Inventario de rutas sin diferencias. cobertura.tsv compara las 165 rutas con solo 401 de la fase anterior con 1.233 peticiones. Se ejercitaron 32 rutas autenticadas adicionales, incluidas 16 escrituras. Quedan 133 con solo 401, incluidas 46 escrituras.

## Límites

Sin comprobación visual en navegador ni prueba de concurrencia. La validación por nombre no garantiza exclusión entre dos solicitudes simultáneas. Se conserva la caducidad de cinco minutos de las exportaciones. No se modifican registros históricos ni restricciones de la base de datos.
