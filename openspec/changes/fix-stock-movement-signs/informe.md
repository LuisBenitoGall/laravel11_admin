# Fase 11.6 — Tipos de movimiento de almacén

Base bf72123b de refactor_laravel13. Se corrige el bloqueo de verify-stock-movements sin cambiar el esquema, reescribir históricos ni modificar permisos. El catálogo es global y exige el módulo stocks. No registra operaciones físicas ni calcula saldos.

## Contrato

| Formulario | Persistencia | Etiqueta en español |
| --- | --- | --- |
| s | + | Sumar |
| r | - | Restar |
| x | T | Traspaso |
| y | Sin equivalencia | Devolución interna, visible y deshabilitada |

Solo s, r y x se aceptan al crear. La edición mantiene el signo. Listado, exportación y edición traducen el valor almacenado. Un signo histórico desconocido se presenta sin etiqueta y una explicación ausente o nula como texto vacío. El filtro da prioridad a signos y códigos exactos sobre fragmentos de etiqueta y admite mayúsculas y minúsculas. La exportación usa la consulta actual del listado sin la caché de cinco minutos.

## Evidencia

Copia aislada de laravel11_admin con PHP 8.4, datos sintéticos, configuración de pruebas verificada y comunicaciones externas bloqueadas. Ejecutar vendor/bin/phpunit --do-not-cache-result --filter StockMovementTest en ese entorno.

- Antes de la corrección fallaban las dos pruebas nuevas. La petición con y producía 500. Ahora test_unsupported_signs_are_rejected_without_writes comprueba 422 y cero escrituras para y, signos de almacenamiento y un código desconocido.
- test_catalog_filters_and_current_export_after_writes sustituye la llamada directa al controlador por POST validados. Comprueba los tres signos, lectura desde otra empresa autorizada, edición, filtros de código, signo y etiqueta completa y parcial en español, y exportación repetida tras alta, modificación y baja.
- SQLite en memoria, 8 pruebas y 423 aserciones de stock. Suite completa con 446 superadas de 447 y 6721 aserciones. Omisión conocida de ContactDataTest por la nulabilidad de company_id exclusiva de MySQL.
- Inventario de 488 rutas idéntico a 11.5. Las ocho rutas de stock tienen respuestas positivas, incluida edición con 200. No se observaron 500 de stock en la regresión.
- Compilación Vite de cliente y SSR en destinos independientes, 3127 y 273 módulos. Prueba JSX aislada con hooks simulados de Create y RadioButton para comprobar los cuatro valores, la desactivación exclusiva de y y los tres cambios de selección. Sin prueba visual de navegador ni descarga del archivo final de exportación.
- Sintaxis PHP, git diff --check y coincidencia de los ocho archivos con la copia ensayada correctos. OpenSpec estricto con 74 elementos válidos.
- MySQL 8.4 desechable, StockMovementTest con 8 pruebas y 423 aserciones correctas, cierre verificado.
