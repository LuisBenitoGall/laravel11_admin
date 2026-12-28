# Fase 11.4 — Permiso de contratación de módulos

Base 012b7e8f de refactor_laravel13. El POST company-modules.toggle incorpora el mismo middleware permission:company-modules.index que el listado. Se mantienen los controles administrativos, la empresa de sesión y los efectos del controlador. No se crean permisos ni se cambian roles.

## Límites deliberados

El permiso del listado permite modificar la contratación. La pantalla muestra módulos activos de nivel 3. Por decisión expresa el servidor sigue permitiendo activar y retirar por petición directa módulos inactivos y de otros niveles. El recálculo de companyModules incluye sus slugs si están vinculados. No se cambia el tratamiento de identificadores inexistentes o eliminados, ni se alteran vínculos históricos.

## Escenarios y verificación

En una copia aislada de laravel11_admin con PHP 8.4, configuración de pruebas verificada, claves temporales, datos sintéticos, red externa bloqueada y servicios simulados, ejecutar vendor/bin/phpunit --do-not-cache-result --filter CompanyAdministrationTest.

- test_module_toggle_requires_index_permission_before_any_activation_or_removal reprodujo 302 sin permiso antes del cambio. Ahora comprueba 403 en alta y retirada, la misma sesión y los mismos vínculos incluidas bajas lógicas.
- test_optional_module_changes_refresh_only_the_active_company_session verifica ambos cambios autorizados, redirección y sesión, enviando otra empresa en el cuerpo y conservando sus vínculos.
- test_authorized_direct_toggle_keeps_support_for_modules_outside_the_listing comprueba la diferencia entre pantalla y POST con un módulo inactivo de nivel 3 y otro activo de nivel 2.
- SQLite en memoria con CompanyAdministrationTest y AdminRouteCoverageTest, 20 pruebas correctas y 1398 aserciones. Suite completa con 438 superadas de 439 y 6373 aserciones. Omisión conocida de ContactDataTest por la nulabilidad de company_id exclusiva de MySQL.
- Inventario de 488 rutas frente a 11.3. Única diferencia en el middleware del POST. Sintaxis PHP y git diff --check correctos. Los dos archivos modificados coinciden con la copia ensayada. OpenSpec estricto con 72 elementos válidos.
- Sin cambios de interfaz, pruebas de navegador ni recompilación.
- MySQL 8.4 desechable, solo CompanyAdministrationTest. 18 pruebas y 281 aserciones correctas, cierre verificado.
