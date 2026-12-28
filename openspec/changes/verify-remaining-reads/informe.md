# Fase 10.15 · Lecturas pendientes

Base ec9aadac de refactor_laravel13 en laravel11_admin. Cambio vinculado a refactor-laravel13-php84. Se compararon 634 archivos PHP del proyecto con la copia de prueba antes de editar.

## Resultados del inventario

cobertura.tsv recoge las 35 rutas pendientes de verify-remaining-writes, observadas en una ejecución SQLite de 1676 solicitudes mediante método, plantilla de ruta y estado. Ninguna queda exclusivamente en 401. Hay 26 con respuesta 200 en algún escenario, incluidas la página de aviso error.403 y la descarga de una plantilla simulada. Las otras nueve siguen incompletas.

| Rutas | Respuesta autenticada | Obstáculo |
| --- | --- | --- |
| budget-patterns.index | 500 | Falta BudgetPatternFilterRequest |
| budgets.index, budgets-from-providers.index | 500 | Falta BudgetFilterRequest |
| deliveries.index | 500 | Falta DeliveryFilterRequest |
| effects.index | 500 | Falta EffectFilterRequest |
| invoices.index | 500 | Falta InvoiceFilterRequest |
| vehicles.index | 500 | Falta VehicleFilterRequest |
| orders.index, work-orders.index | 403 | OrderFilterRequest::authorize devuelve false incluso con permisos y Super Admin |

Las pruebas de caracterización verifican la excepción específica o la denegación. Al habilitar estas funciones habrá que sustituir esas expectativas por pruebas funcionales. No se han creado clases ni habilitado rutas de esos módulos.

## Escenarios en RemainingReadRoutesTest

- Panel. test_panel_routes_require_their_permissions prueba permisos y falta de módulo. test_scoped_indexes_exports_and_create_forms_after_switch comprueba cuentas bancarias, áreas y centros de trabajo en dos empresas. test_workplace_path_cannot_override_company_even_for_super_admin comprueba los parámetros de ruta.
- Fichas. test_commercial_directories_and_forms verifica las relaciones de clientes y proveedores y las pantallas de sectores y listas. test_product_pattern_and_product_forms comprueba patrones propios y ajenos y el alta de productos.
- Galería. test_product_images_require_access_and_support_conditional_requests conserva module_products y products.show para usuarios ordinarios, distintos del permiso products.index de la vista rápida. ProductPolicy ahora consulta el vínculo company_modules.module_id con un módulo products activo sin bajas lógicas. La corrección afecta a las operaciones que comparten esa comprobación. Se mantiene la denegación de productos ajenos incluso con Super Admin.
- Se reprodujeron el 500 por tratar MAX(updated_at) como objeto y el 304 obsoleto tras pasar de cero a una imagen en el mismo segundo. Se convierte la fecha a Carbon y se incluyen cantidad e identificador máximo en la versión de caché. Se comprueban 200, ETag, Last-Modified, 304, filtrado de imágenes y denegaciones. Una modificación sin cambio de fecha, recuento ni identificador máximo podría conservar el ETag.
- CRM. test_new_contacts_use_active_company_and_pending_types comprueba empresa, tipo y validación. Se conserva el acceso sin permiso específico dentro del módulo CRM. test_import_screen_missing_and_present_template_and_generated_workbook verifica pantalla, descarga simulada y 404 por ausencia. Se abrió la muestra XLSX generada y se comprobaron cabecera y 600 filas. El botón de muestra sigue comentado. No se encontró storage/app/templates/contactos-import.xls en el proyecto local. La plantilla real requiere verificación antes de desplegar.
- Navegación. test_navigation_filters_modules_and_permissions_and_preserves_alert usa JSON sintético y comprueba el filtrado por módulo y permiso y el aviso de sesión. Sin prueba visual de navegador ni validación del contenido real de los archivos.
- Incompletas. test_incomplete_indexes_have_known_missing_requests_after_permission_check y test_order_filter_denies_both_indexes_even_for_super_admin documentan las nueve rutas de la tabla.

## Reproducción

En una copia desechable de laravel11_admin con PHP 8.4 y Laravel 13, sin entorno ni configuración cacheada del proyecto, comprobar entorno testing, conexión aislada, caché y sesión en memoria, correo simulado y comunicaciones externas bloqueadas. Ejecutar php vendor/bin/phpunit --filter RemainingReadRoutesTest y luego php vendor/bin/phpunit en cada motor.

- SQLite en memoria. 11 pruebas específicas con 391 aserciones. Suite completa con 415 superadas, una omisión conocida en ContactDataTest y 5993 aserciones.
- MySQL 8.4. 416 pruebas superadas y 6013 aserciones. Se verificaron el directorio desechable y el cierre del servidor y puerto.
- Sintaxis PHP, revisión de diferencias y validación estricta OpenSpec. Sin operaciones sobre producción.
