# 13.6.6 · Carga inicial de Bancos y Divisas

Base 385f0553 de refactor_laravel13 más los modelos Bank y Currency y FinancialCatalogTest de esta fase. Se conservan permisos, rutas, formularios, esquema y JSON de origen. Sin escrituras sobre catálogos reales.

## Reglas y escenarios

- Bancos reutiliza los normalizadores del modelo. Los identificadores vacíos o inválidos se guardan como null. Se mantiene la prioridad SWIFT, LEI y después slug. Una fila de origen trae un LEI de ocho caracteres, que no cumple la longitud de 20. La primera ejecución de la prueba esperaba el texto original y se corrigió esa expectativa.
- Divisas conserva la última fila válida por código en el orden de primera aparición de los códigos. La primera identidad conserva el slug natural disponible. Para las siguientes se añade el código en minúsculas. Se reservan los slugs naturales y los históricos y se añade un contador solo si vuelve a haber colisión. Los nombres visibles quedan intactos.
- Ambas cargas insertan en una transacción sin upsert. Si ya hay filas visibles, la carga no hace cambios. Si solo hay bajas lógicas, se omiten las identidades históricas y se cargan las nuevas. No se restauran bajas ni se reparan automáticamente instalaciones incompletas.
- Por decisión del responsable, la edición de Divisas conserva la exigencia de nombre y número únicos y la regeneración del slug. Esto puede impedir guardar otros cambios en divisas homónimas o con números compartidos. No se ha ampliado el alcance a la edición.

## Reproducción

En la copia privada de 13.6.5 con los dos modelos y la prueba actualizados, ejecutar vendor/bin/phpunit --do-not-cache-result --filter FinancialCatalogTest y después la suite sin filtro con --display-skipped. Usar PHP 8.4.27, sin entorno ni caché de configuración, SQLite en memoria o MySQL 8.4.3 desechable y verificado por directorio en 127.0.0.1 puerto 33877. Mantener el bloqueo de servicios externos y los dobles de prueba. No ejecutar contra servicios compartidos.

FinancialCatalogTest compara las identidades bancarias y el nombre y slug de cada código de divisa contra los JSON versionados. Verifica denegación sin escrituras, acceso autorizado, segundo GET, llamada repetida y conjunto completo de identificadores exportados. En la prueba con bajas, se reservan tres bancos y una divisa con un slug que precisa desambiguación. Se esperan 241 y 298 altas respectivamente. Estas pruebas sustituyen la sonda de 13.6.5, que esperaba el mismo slug para nombres compartidos.

## Regresión

- SQLite en memoria. 476 pruebas, 7971 aserciones, 475 superadas y una omitida por requerir MySQL para notas históricas.
- MySQL 8.4.3. 476 pruebas superadas y 7991 aserciones, sin omisiones. Se verificó el cierre del servidor privado.

## Comprobación en Chrome

Repetir el ensayo de accept-forms-exports en SQLite desechable omitiendo las altas iniciales de Bank y Currency en router164.php, sin los envíos de formularios y limitando el bucle y las aserciones finales a banks y currencies. De las 33 pantallas del inventario solo se ejecutaron estas dos. Las cuatro solicitudes de exportación respondieron HTTP 200 sin diálogos ni excepciones JavaScript. Excel contenía 244 filas de bancos y 299 de divisas, sin contar las cabeceras. En ambos PDF se comprobó la firma y el marcador de final, no cada celda.

| Catálogo | MySQL 13.6.5 | Identidades en ambos motores 13.6.6 | Ausentes |
|---|---:|---:|---:|
| Bancos | 152 | 244 | 0 |
| Divisas | 277 | 299 | 0 |

La fase no autoriza el paso a preproducción ni el despliegue.
