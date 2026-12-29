# 13.4 · Rendimiento del catálogo

Referencia e78c5f7d en refactor_laravel13. Se cotejaron 1.116 archivos de la copia aislada con la rama antes de editar. La única modificación de ejecución es la carga anticipada de creador, editor, avatar y teléfonos en ProductController::dataQuery. Se mantiene la comprobación de empresa de cada petición y el filtro company_id. No se modificaron permisos, recursos, React ni dependencias.

## Prueba reproducible

En una copia de pruebas sin configuración compartida, con SQLite en memoria o MySQL desechable y servicios simulados, ejecutar `php vendor/bin/phpunit --filter product_authorship`. Los dos casos de ProductCatalogTest solicitan una y diez filas con filtro de referencia, dos autores distintos, avatar público, teléfono y un producto ajeno. Comprueban la primera fila, los datos de autoría y el total paginado o exportado. El contador de lecturas de users, user_images y phones incluye la serialización. Antes fallaron las dos comparaciones con 60 lecturas frente a un máximo de 7 en listado y 6 en exportación.

## Medición HTTP local

[Mediciones](mediciones.tsv) con PHP 8.4 y SQLite, una copia nueva de la misma base sintética de aceptación por versión, sesión en memoria, idioma español, reloj fijo y SSR desactivado. Se repitieron las once pantallas HTML de 12.5 sin añadir productos. Para page se solicitó GET /admin/products?per_page=100 con cabeceras Inertia y para export GET /admin/products/filtered-data. En cada petición de catálogo se prepararon 1, 10 o 50 productos locales con referencias distintas y el mismo usuario como creador y editor dentro de una transacción revertida. Se midió solo la petición con hrtime y DB::listen.

Cada versión superó 102 peticiones HTTP 200 y 240 aserciones. Se descartó la primera de seis repeticiones por escenario y se tomó la mediana de las otras cinco. Coincidieron los 36 pares de hashes SHA-256 del JSON de filas en props.table.rows.data o products. La comparación no incluye toda la página ni metadatos de sesión.

Con 50 productos el listado pasó de 310 a 16 consultas y de 127,97 a 54,68 ms. La exportación pasó de 305 a 11 consultas y de 102,66 a 33,36 ms. Con un producto se mantuvo el número de consultas y exportar tardó 2,22 ms más. Las once pantallas conservaron sus recuentos SQL con variación de tiempos en ambos sentidos. La muestra local no garantiza mejoras generales frente a Laravel 11 ni mide carga concurrente, memoria en exportaciones masivas o latencia de producción.

## Regresión

SQLite en memoria registró 470 casos y 7.318 aserciones sin fallos, con una omisión de ContactDataTest por notas históricas sin empresa. MySQL desechable superó los 470 casos y 7.338 aserciones, incluido el omitido. Instancia cerrada. La regresión integral de la rama queda en 13.6.1. Sin autorización de despliegue.
