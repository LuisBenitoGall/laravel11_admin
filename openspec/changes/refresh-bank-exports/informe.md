# 14.1.E · Vigencia de la exportación de bancos

Base 924fe031 de refactor_laravel13. [BankController](../../../app/Http/Controllers/Admin/BankController.php) ya utilizaba la consulta compartida del listado, pero guardaba la colección durante cinco minutos. Se retiró exclusivamente ese almacenamiento y su importación PHP. Las entradas antiguas pueden expirar sin utilizarse. Cada exportación vuelve a consultar el catálogo global, sin paginar y con los mismos filtros y orden. Se mantienen BankFilterRequest, BankResource, la clave banks y los controles de acceso.

## Evidencias

- En la copia privada check141e con datos sintéticos, la ejecución previa de [FinancialCatalogTest](../../../tests/Feature/FinancialCatalogTest.php) con el filtro bank_export falló en los cinco casos nuevos. Una petición repetida tras alta, edición, cambio de estado o baja lógica no coincidía con el listado. Una consulta sin coincidencias siguió vacía tras el alta.
- Tras el cambio, PHPUnit 12.5.37 con PHP 8.4.27 superó 24 pruebas y 1223 aserciones. Se compararon todos los campos de la exportación con las páginas de una fila del listado por nombre ascendente, excluyendo un banco ajeno al filtro. Se verificaron también la ausencia de importación al exportar en vacío, el 403 sin banks.index y la redirección al panel sin settings. No se vació la caché ni se adelantó el reloj entre consultas.
- Para reproducir, usar exclusivamente una copia aislada sin configuración cacheada ni archivos de entorno, con APP_ENV testing, SQLite en memoria, caché y sesión array, servicios simulados y conexiones externas bloqueadas. Ejecutar `php vendor/bin/phpunit --do-not-cache-result tests/Feature/FinancialCatalogTest.php`. Se utilizó la copia privada fuera del sandbox por las restricciones de PHP de 14.1.B. Las huellas de controlador y prueba coinciden con la rama.
- La [prueba de 14.1.D](../prevent-empty-table-exports/exports.cjs) se repitió con Node y las dependencias de check141d. Pasaron 224 escenarios simulados, con 82 descargas en memoria, 82 resultados vacíos y 60 errores. Se verificó la sintaxis de los dos archivos PHP.

## Límites

Sin cambios de cliente ni recompilación, navegador real, MySQL o regresión global. No se midió el coste de repetir la consulta en catálogos grandes. Se conserva la diferencia previa entre los campos ordenables de React y los admitidos por BankFilterRequest, que acepta name y created_at mientras dataQuery no contempla created_at. Se deja para revisión independiente. No se regeneró la entrega.
