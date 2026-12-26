# Fase 10.6 · Maestros financieros

Cambio de refactor-laravel13-php84 sobre a36551de. Bancos, divisas y tipos de IVA dependen de settings. Los tipos de cuenta contable dependen de accounting. Los cuatro catálogos son globales. Se mantienen permisos, rutas, interfaz y esquema.

## Evidencia por escenario

En una copia aislada con PHP 8.4, comunicaciones externas bloqueadas y datos sintéticos, ejecutar php vendor/bin/phpunit --filter FinancialCatalogTest y después php vendor/bin/phpunit. Usar SQLite :memory: y una instancia exclusiva de MySQL para la regresión.

- test_shared_catalog_lifecycle verifica en los cuatro maestros altas, nombres obligatorios, edición, cambio de empresa y consulta y exportación filtrada. Comprueba SWIFT de ocho caracteres completado con XXX. Para bancos, divisas e IVA comprueba cambio de estado y baja lógica.
- test_denied_writes_leave_catalog_unchanged verifica rechazos sin permisos y redirección al panel sin módulo. El cambio de estado de divisas exige currencies.status. Bancos e IVA utilizan el permiso de edición.
- test_account_selector comprueba la selección AJAX de hijos ordenados y el rechazo sin AJAX. La ruta conserva el control de módulo sin permiso específico.
- test_iva_rejects comprueba límites y precisión en alta y actualización.
- test_unknown_currency_status y el ciclo de divisas reproducían 500 al clonar una divisa ausente o eliminada. Ahora se obtiene el 404 previsto.
- test_account_modes y test_historical_unknown_mode reproducían el alta de un modo ajeno al formulario y el fallo posterior de consulta. Se aceptan a, p, g y vacío. Edición, listado y exportación omiten la etiqueta de modos históricos desconocidos sin modificar su valor.

## Resultados

Cuatro casos fallaban antes de las correcciones. Tras aplicarlas, 13 casos específicos superados con 243 aserciones.

- SQLite con observador de rutas, 317 de 318 superadas y 4.166 aserciones. Se omite la prueba de notas históricas por la nulabilidad del esquema.
- MySQL desechable, 318 de 318 superadas y 4.186 aserciones. Cierre verificado.
- Inventario de rutas sin diferencias. cobertura.tsv compara las 196 rutas con solo 401 de la fase anterior con 1.113 peticiones. Se ejercitaron 31 rutas autenticadas adicionales, incluidas 14 escrituras. Quedan 165 con solo 401, incluidas 62 escrituras. Los códigos de respuesta no acreditan todas las variantes funcionales.

## Límites

La ruta accounting-account-types.destroy sigue sin método. No se habilitó ni se contabiliza como probada. No se ejecutaron importaciones, exportaciones de traducciones ni comprobaciones visuales de navegador.
