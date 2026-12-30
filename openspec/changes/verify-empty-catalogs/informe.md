# 13.6.5 · Inicialización con MySQL

Revisión 7b9109f4 de refactor_laravel13. Verificación local, sin cambios de aplicación. **Aceptación de los dos catálogos bloqueada.** La incidencia corresponde a altas iniciales en bases vacías. No se consultaron datos reales ni se puede inferir el estado de instalaciones existentes.

## Prueba adicional de integridad

Se ejecutaron dos casos independientes de la suite habitual. Ambos fallaron al comparar el número guardado con los identificadores del origen, tras 22 aserciones en total. En ambos se verificaron denegación sin permiso sin escrituras, primer GET autorizado, segundo GET sin cambios y JSON de exportación con tantas filas como la tabla. El HTTP 200 y la estabilidad posterior ocultan pérdidas durante la primera importación.

| Catálogo | Filas JSON | Identidades esperadas | Filas guardadas | Identidades ausentes | Slugs distintos del último nombre del código |
|---|---:|---:|---:|---:|---:|
| Bancos | 244 | 244 | 152 | 92 | 0 |
| Divisas | 437 | 299 | 277 | 22 | 1 |

- Bancos usa SWIFT, luego LEI y finalmente el nombre normalizado. En 93 filas el LEI es una cadena vacía. Bank::import conserva ese valor y MySQL resuelve la colisión del índice único de LEI actualizando una misma fila. En SQLite el último upsert indica slug, pero la restricción es compuesta con deleted_at.
- Divisas usa el código alfabético. Hay 21 nombres normalizados compartidos por varios códigos y siete códigos con varios nombres. Currency::import pide actualizar por código, pero MySQL también resuelve colisiones por slug único. SQLite rechaza el duplicado. El último nombre del JSON es una referencia de diagnóstico, sin decidir cuál debe prevalecer.

## Reproducción

Partir de la copia privada de 13.6.1 con la revisión indicada y los JSON versionados. Usar PHP 8.4.27 y MySQL 8.4.3 desechable nuevo con escucha exclusiva en 127.0.0.1, puerto 33877. Comprobar directorio real mediante @@datadir, usuario limitado a laravel11_admin_testing y configuración efectiva de testing sin URL o socket alternativos. Mantener el bloqueo de red externa de 13.6.2, correo y caché en memoria, sesión array, colas simuladas y URL local en puerto 18764. Sin archivos de entorno ni configuración cacheada.

Copiar [la prueba](CatalogProbeTest.php.txt) a la raíz de la copia como CatalogProbeTest.php, fuera de tests. Ejecutar con el aislamiento anterior y vendor/bin/phpunit --do-not-cache-result --filter test_empty_ CatalogProbeTest.php. Las líneas PROBE resumen la comparación. Ejecutar aparte vendor/bin/phpunit --do-not-cache-result --display-skipped para la suite de rama. La prueba adicional queda fuera de la suite mientras se decide la política de importación.

## Decisiones pendientes

Propuesta para una fase independiente. Normalizar identificadores bancarios vacíos a null y resolver explícitamente el caso sin identificadores. Mantener todos los códigos de divisa distintos con slugs únicos deterministas y acordar la prioridad entre varios nombres de un código. Probar ambos motores y no modificar catálogos ya poblados sin una revisión específica.

## Regresión de rama

PHPUnit 12.5.37 completó las 473 pruebas con 7365 aserciones, sin omisiones ni fallos. Incluye ContactDataTest::test_historical_notes_without_company_are_visible_but_read_only, omitida en SQLite. Tras corregir el arranque local y la invocación del ejecutor se verificó el cierre del servidor privado y la liberación del puerto.
