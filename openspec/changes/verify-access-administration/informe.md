# Fase 10.12 · Administración de acceso

Base 64139389 de refactor_laravel13. Cambio vinculado a refactor-laravel13-php84.

## Escenarios y pruebas

AccessAdministrationTest usa dos empresas sintéticas y almacenamiento simulado para secondary-menu.json y functionalities.json.

- test_local_role_creation_validation_and_directory comprueba altas, nombres con prefijo de empresa, edición, borrado y exportación. Se valida el nombre que se va a guardar, incluido el prefijo en el límite de longitud.
- test_universal_and_foreign_roles_are_not_local_even_with_all_role_permissions y test_super_admin_manages_global_roles_but_not_foreign_roles comprueban roles globales y ajenos. El middleware ya aislaba los roles de otras empresas. Se exige Super Admin para roles sin empresa, universales y el propio rol Super Admin. Se mantiene la administración de este último, incluida la posibilidad de borrarlo. El formulario solo muestra la opción universal a Super Admin.
- test_role_export_cache_separates_company_and_super_admin_visibility comprueba el cambio de empresa y la retirada del rol privilegiado con caché previa.
- test_individual_and_bulk_assignment_preserve_unrelated_permissions cubre altas y bajas individuales, por lote y validación de identificadores.
- test_catalog_permissions_and_settings_module_are_required cubre denegaciones, conservación de datos y ausencia del módulo settings.
- test_module_lifecycle_keeps_initial_permission_and_rejects_collisions cubre la generación de JSON, el estado, la baja lógica y la reserva del slug, incluidos registros eliminados. Al renombrar un módulo el permiso module_* conserva su nombre anterior, por lo que puede divergir del slug.
- test_functionality_and_permission_lifecycle_and_missing_targets cubre destino existente sin baja lógica, permisos generados y retirada de vínculos al borrar permisos. Se conservan los permisos globales actuales. La creación y edición de funcionalidades requieren además modules.edit. La ruta permissions.edit sigue sin método. No se ha habilitado.

## Verificación

En una copia aislada con PHP 8.4, entorno testing, caché y sesión en memoria, correo simulado, red externa bloqueada y sin configuración cacheada, ejecutar php vendor/bin/phpunit --filter AccessAdministrationTest y después php vendor/bin/phpunit sobre bases desechables.

- SQLite en memoria. 8 pruebas específicas y 185 aserciones. Suite completa con 389 superadas y una omisión conocida de notas históricas, 5349 aserciones.
- MySQL 8.4. 390 pruebas superadas y 5369 aserciones. Se verificaron los procesos secundarios mediante sus PID y puertos, el directorio de datos de la instancia utilizada y el cierre de ambos servidores de prueba.
- La observación de 1505 solicitudes SQLite registra método, plantilla de ruta y estado. cobertura.tsv compara las 70 rutas pendientes de 10.11. Se cubren 25 adicionales, quedan 45 solo con 401, seis sin GET. Un 302 puede ser una denegación o una redirección de éxito. Los tests comprueban los efectos.
- JSX compilado con esbuild. Sin prueba visual de navegador ni compilación integral de producción. Sin migraciones de aplicación, despliegue ni cambios en servicios compartidos.
