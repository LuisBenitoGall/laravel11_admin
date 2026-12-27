# Fase 10.10 · Tipos de movimiento de stock

Cambio de refactor-laravel13-php84 sobre 5ff64ae8. El catálogo es global y exige el módulo stocks y permisos por acción. La tabla no registra movimientos físicos, productos, empresas ni cantidades. StockController está vacío. No se puede verificar el cálculo de saldos con estas rutas.

## Bloqueo funcional conservado por decisión expresa

El formulario y HasSignStockMovementsTrait usan s, r, x, y. El modelo y la restricción chk_sm_sign solo admiten +, - y T. No se ha establecido equivalencia para devolución interna. No se cambiaron los signos, la interfaz ni la base de datos.

Diagnóstico HTTP independiente en SQLite en memoria con la preparación de StockMovementTest y permisos index, create y edit. Para reproducir, enviar POST JSON a stock-movements.store con name Prueba, acronym PRB y cada sign indicado en una tabla vacía. Luego crear un registro con movement(), guardar sucesivamente los tres signos del modelo y solicitar las tres rutas de lectura sin filtros.

| Operación | Resultado observado |
| --- | --- |
| Alta con cada uno de s, r, x, y | 500 por signo incompatible, cero filas creadas |
| Alta con cada uno de +, - y T | 422 por validación del formulario |
| Listado, exportación con resultados y pantalla de edición con +, - o T | 500 al buscar la etiqueta del signo |

El escenario de consulta compartida con resultados y el alta desde el formulario siguen bloqueados. La edición por PUT funciona, pero su redirección conduce a la pantalla afectada. La suite no considera esos errores éxitos funcionales. No se desactivaron restricciones para simular una lectura correcta.

## Correcciones verificadas

- test_store_persists comprueba directamente el controlador con signos compatibles con el modelo, sin pasar la validación HTTP. Se eliminó la escritura de basic, columna inexistente. El mutador genera el slug y se persiste el estado. Se dejan intactos consumo interno y límite.
- test_update_renames verifica por PUT la regeneración del slug al renombrar, el signo no editable, el reemplazo completo de explicaciones y la desactivación al omitir estado.
- test_uppercase_uniqueness comprueba normalización previa, exclusión del registro propio y tratamiento de bajas. El alta reserva las siglas eliminadas y la edición permite reutilizarlas.
- test_permissions, test_create_form y test_empty_catalog cubren los permisos, ausencia de módulo, formulario, validación y consultas sin resultados.
- test_status_and_soft_delete comprueba estado, baja lógica desde otra empresa autorizada y conservación de los atributos de dos productos con gestión de stock.

## Regresión y cobertura

En copia aislada con PHP 8.4 y comunicaciones externas bloqueadas, ejecutar php vendor/bin/phpunit --filter StockMovementTest y después php vendor/bin/phpunit. Usar SQLite :memory: y una instancia exclusiva de MySQL con datos sintéticos.

- 7 casos específicos con 109 aserciones. SQLite con observador de rutas, 365 de 366 superadas y 4.916 aserciones. Se omite la prueba de notas históricas por la nulabilidad del esquema.
- MySQL 8.4.3 desechable, 366 de 366 superadas y 4.936 aserciones. Cierre verificado.
- Inventario de rutas sin diferencias. cobertura.tsv compara 102 rutas de la fase anterior con 1.344 peticiones de la suite. Ocho rutas de stock registran algo más que 401. El GET de edición solo registra 401 y 403. El 302 del alta corresponde al módulo ausente. El diagnóstico separado no forma parte del TSV. Quedan 94 rutas con solo 401, incluidas 29 de método distinto de GET.
- Sin pruebas visuales ni operaciones sobre producción.
