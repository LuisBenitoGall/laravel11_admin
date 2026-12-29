# 13.6 · Exposición de limitaciones

Revisión 5d1bba2e en refactor_laravel13. Coincidieron por SHA-256 los 1.107 archivos cotejados de aplicación, configuración, recursos, pruebas, menús y bloqueos en la copia aislada. No se modificaron rutas, permisos ni pantallas.

## Dictamen

Mantener fuera del cómputo funcional las [74 limitaciones](limitaciones.tsv) de 12.1. Se conservaron método, URI, nombre y acción. Sobre 480 rutas con controlador de la aplicación, la reflexión identificó 64 métodos ausentes o no públicos y una clase ausente (marketing.index). Nueve índices adicionales tienen respuesta 501 controlada. Las rutas fuera de ese espacio de nombres no entran en el denominador de 480.

**Bloqueo de navegación detectado.** Hay además [13 destinos de menú sin ruta](menu-sin-ruta.tsv) en producción industrial (slug production), calendario, horarios y cuestionarios. Con todos los permisos y módulos sintéticos, la construcción de batches.index en Sidebar.jsx:463 provocó una excepción de Ziggy y dejó el panel sin contenido. Cada uno de los trece produjo ese mismo resultado por separado, sin hacer clic en el destino. No son rutas registradas. Su exposición depende del menú que reciba cada usuario. Se forzaron también módulos no activos en la sesión sintética para comprobar el caso límite. No se acredita exposición real en producción. Recomiendo resolver este bloqueo antes de fijar la candidata de 13.6.1, previa decisión sobre la interfaz.

## Clasificación de las 74 rutas

| Exposición | Total | Tratamiento |
|---|---:|---|
| Enlace visible al desplegar el menú | 49 | 40 destinos sin implementación y nueve avisos 501. Revisar la oferta por módulo antes de publicar. |
| Baja visible con permiso | 1 | accounting-account-types.destroy carece de método. Riesgo de fallo al confirmar. Conservar por decisión de 11.8. |
| Redirección condicional | 1 | CompanyController:562 apunta a companies.select-form si no hay selección y hay varias empresas. No se acreditó el recorrido completo. |
| Importaciones comentadas | 2 | Customer y Provider, sin botón activo por esa vía. |
| Manejadores sin conectar | 2 | customers.update y providers.update. Las fichas guardan con companies.update. |
| Filtradas en la barra | 2 | purchase-products inactiva y schedule-event-types dentro del módulo excluido schedule. |
| Sin enlace identificado | 17 | Incluye dos DELETE de usos contables y firma. No descartar clientes externos o URLs directas. |

Se revisaron literales en app, resources/js, resources/views y database/seeders excluyendo ziggy.js. Los nombres de permisos y el campo search no demuestran navegación. La condición de baja se comprobó en AccountingAccountType/Index.jsx:168 y Edit.jsx:70, y el envío en Partials/Header.jsx:366. Nunca se confirmó una baja ni se invocaron escrituras incompletas.

## Evidencia y repetición

1. Usar la copia aislada de 13.5, PHP 8.4, sin entorno ni caché de configuración, SQLite en memoria con RefreshDatabase, sesión y caché array, correo y colas simulados y red bloqueada. Enumerar app('router')->getRoutes() y comprobar class_exists, method_exists y ReflectionMethod::isPublic. Para [classify.cjs](classify.cjs), guardar inventory136.tsv sin cabecera con métodos unidos por barra vertical, URI, nombre, acción y estado (OK, clase o método), y copiar el TSV de 12.1 como limits136.tsv.
2. Con la preparación de FinancialCatalogTest, usar empresa activa y los slugs de storage/json/secondary-menu.json en companyModules. GET /secondary-menu devolvió vacío sin permisos. Con caché de prueba nueva, module_ por módulo y permiso .index por función devolvió 19 grupos. Guardar la respuesta sintética como menu136.json. Al cambiar permisos en la misma prueba se reutilizó la respuesta vacía. Esta observación no verifica la invalidación en la gestión real de permisos.
3. En Chrome 159 y Playwright, reproducir el panel sintético de 13.5 a 1440 px, interceptar todas las solicitudes y simular /secondary-menu. Comparar la respuesta completa y cada destino sin ruta por separado. Para aislar los enlaces registrados, excluir solo en la respuesta simulada los destinos sin ruta. Desplegar los grupos con data-bs-target y reunir los pathname de enlaces visibles como expanded136.json (61 enlaces). Ejecutar node classify.cjs dentro de esa copia. Se observaron 49 coincidencias con las limitaciones. Este escenario no representa un menú predeterminado.
4. Generar respuestas independientes de listado y edición con un tipo contable sintético, permiso de índice, alta y edición, y dos perfiles con y sin destroy desde el inicio. Reiniciar el generador de Ziggy para cada HTML. Se observó un icono de baja en cada vista autorizada y cero en ambas sin permiso. Cuatro pruebas auxiliares de inventario, menú y perfiles superaron 13 aserciones.
5. PHPUnit sin caché de resultados sobre tests/Feature/RemainingReadRoutesTest.php y tests/Feature/FinancialCatalogTest.php superó 25 pruebas y 806 aserciones. Incluye denegaciones 403, avisos 501 JSON e Inertia y controles de módulo. No se ejecutó todavía la regresión integral ni se autoriza despliegue.
