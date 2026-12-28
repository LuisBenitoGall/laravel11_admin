# Fase 11.7 — Índices pendientes de implementación

Base 98106963 de refactor_laravel13-php84. La respuesta 501 comunica que el listado aún no está disponible. Las nueve consultas siguen pendientes. No se crearon tablas, permisos ni registros de negocio.

## Diagnóstico en el repositorio

No se localizaron migraciones de creación de las tablas de estos listados. No se inspeccionaron bases compartidas. Las siete primeras rutas devolvían 500 por seis clases de validación ausentes. Las dos últimas devolvían 403 incluso a Super Admin porque OrderFilterRequest deniega siempre.

| Índice | Dependencias y decisiones pendientes |
| --- | --- |
| budget-patterns.index | Faltan solicitud, modelo, recurso y pantalla de patrones. Confirmar esquema y empresa. |
| budgets.index | Falta BudgetFilterRequest, modelo, recurso y pantalla. La consulta usa Order. |
| budgets-from-providers.index | Comparte el controlador anterior. Definir separación de presupuestos recibidos y emitidos. |
| deliveries.index | Faltan solicitud, modelo, recurso y pantalla. Se usa companies.id en una unión sin incorporar companies. |
| effects.index | Faltan solicitud, modelo, recurso y pantalla. Mantener el módulo accounting. |
| invoices.index | Faltan solicitud, modelo y recurso. El controlador pide Invoices/Index y el archivo singular Invoice/Index está vacío. Mantener accounting. |
| vehicles.index | Faltan solicitud, modelo, recurso y pantalla. La consulta espera ContentFilterRequest. |
| orders.index | dataQuery está vacía y Order/Index.jsx tiene cero bytes. Faltan la consulta local y la definición de filtros. |
| work-orders.index | Usa Order, selecciona columnas de accounting_accounts y comparte la pantalla vacía de pedidos. Definir entidad y ámbito. |

Retirar UnimplementedIndex de cada ruta solo al disponer de su implementación. Verificar permisos propios, empresa activa, datos de prueba de dos empresas, paginación, filtros, consulta vacía y con filas y navegación antes de sustituir el escenario 501.

## Verificación

Copia aislada con PHP 8.4, configuración de pruebas verificada, datos sintéticos, red externa bloqueada y servicios simulados. Compilar cliente y SSR antes de probar la apertura directa. Ejecutar vendor/bin/phpunit --do-not-cache-result --filter "RemainingReadRoutesTest|AdminRouteCoverageTest" y luego la suite completa en SQLite en memoria.

- RemainingReadRoutesTest comprueba 403 sin permiso, 501 en JSON sin caché y apertura directa, navegación Inertia como Super Admin en inglés y redirección al panel sin módulo contable.
- Inventario de 488 rutas. Al descontar el middleware temporal en los nueve índices coincide con 11.6. Registro de las nueve rutas en SQLite con 9 respuestas 401, 9 respuestas 403, 27 respuestas 501 y 2 redirecciones por módulo ausente.
- SQLite y MySQL 8.4 desechable, selección de 14 pruebas y 1680 aserciones por motor. Cierre MySQL verificado. Suite completa SQLite con 447 superadas de 448 y 6893 aserciones. Omisión conocida de ContactDataTest por la nulabilidad de company_id exclusiva de MySQL.
- Cliente y SSR compilados en la copia y localmente. El manifiesto antiguo provocaba un 500 al abrir directamente la nueva página. Se verificó el manifiesto actualizado y la apertura directa en la copia. Sin prueba visual de navegador ni despliegue.
- Sintaxis PHP, coincidencia de los seis archivos de aplicación y pruebas con la copia ensayada y git diff --check correctos. OpenSpec estricto con 75 elementos válidos.
