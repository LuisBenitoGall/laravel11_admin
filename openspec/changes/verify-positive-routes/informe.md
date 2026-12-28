# Fase 11.9 — Cobertura positiva de categorías, productos y correo

Base 9c1d6359 en refactor_laravel13. Solo pruebas y OpenSpec. Se compara el observador HTTP de la suite completa en SQLite con la ejecución de 11.8. Se conservan las repeticiones para distinguir activación y desactivación, rechazo de ciclos y las dos denegaciones de correo.

| Ruta | HTTP en 11.8 | HTTP en 11.9 |
| --- | --- | --- |
| categories.edit | 404 | 200, 403, 404 |
| categories.move | 404, 422, 422 | 204, 403, 404, 422, 422 |
| product-patterns.status | 404 | 200, 200, 403, 404 |
| products.edit | 404 | 200, 200, 403, 404 |
| verification.verify | 403 | 302, 403, 403 |

## Evidencia funcional

- ProductCatalogTest::test_category_edit_and_move_recalculate_only_the_local_branch. El usuario ordinario sin permiso recibe 403 en edición y traslado. Con categories.sectors.update abre Admin/Category/Upsert en modo edit y mueve una rama a grupo/sector en posición 3. La hoja pasa a grupo/sector/hoja con profundidad 2. La rama homónima de otra empresa permanece intacta. Los escenarios previos conservan los rechazos de ciclos, padres ajenos y entorno incorrecto.
- ProductCatalogTest::test_product_edit_reflects_only_active_local_patterns_after_each_status_change. Se comprueban por separado products.edit y product-patterns.edit. El cambio usa la empresa activa aunque el cuerpo indique otra. Se contrastan la respuesta JSON, la persistencia, la lista de patrones en Admin/Product/Edit y los atributos del patrón externo antes y después de cada operación.
- EmailVerificationTest. La simulación selectiva de Verified permite observar RequestHandled. El enlace válido demuestra una única emisión para el usuario autenticado, persistencia de la verificación y redirección al panel con verified=1. Un hash de correo incorrecto y un enlace de 60 minutos abierto tras avanzar el reloj 61 minutos producen 403 sin evento ni verificación. Correo y notificaciones simulados. No se prueba entrega real.

## Reproducción

En una copia aislada de laravel11_admin con PHP 8.4, configuración efectiva de pruebas verificada, recursos compilados, comunicaciones externas bloqueadas y datos sintéticos, ejecutar vendor/bin/phpunit --do-not-cache-result --filter "ProductCatalogTest|ProductCompanyContextTest|CategoryOperationsTest|EmailVerificationTest". Para la regresión SQLite en memoria ejecutar la suite completa con el observador de RequestHandled que recoge método, plantilla URI y estado sin identificadores ni firmas.

- SQLite, selección de 38 pruebas y 411 aserciones. Suite completa con 452 superadas de 453 y 6994 aserciones. Se conserva la omisión de ContactDataTest por la nulabilidad de company_id exclusiva de MySQL.
- Inventario de 488 rutas idéntico a 11.8 y 65 excepciones heredadas sin cambios. Sintaxis PHP correcta, archivos de pruebas idénticos a los ensayados y git diff --check sin errores. OpenSpec estricto con 77 elementos válidos.
- No se modificaron la aplicación, la interfaz ni las dependencias. Sin compilación nueva ni pruebas visuales.
- MySQL 8.4 desechable, selección de 38 pruebas y 411 aserciones correctas, cierre verificado.
