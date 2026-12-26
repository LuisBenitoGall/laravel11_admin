# Fase 10.8 · Operaciones de usuarios

Cambio de refactor-laravel13-php84 sobre 96b4c6f3. Sin cambios de rutas, interfaz, esquema ni dependencias.

## Evidencia por escenario

En una copia aislada con PHP 8.4, datos sintéticos, disco público simulado y comunicaciones externas bloqueadas, ejecutar php vendor/bin/phpunit --filter UserOperationsTest y después php vendor/bin/phpunit. Utilizar SQLite :memory: y una instancia exclusiva de MySQL para la regresión.

- test_directory_export, test_commercial_contacts y test_category_search comprueban listado y exportación locales, alta y edición GET, búsqueda global para vinculación CRM, contactos comerciales y categorías locales frente a ajenas.
- test_quick_view reproduce la selección errónea del contexto CRM a través del parámetro company_id. Se comprueba el cambio de sesión en ambas direcciones, conservando el listado global de empresas vinculadas.
- test_column_preferences y test_favorites verifican columnas por usuario y tabla, alta de favoritos por sesión, respuestas JSON e Inertia y baja GET limitada al titular en la empresa activa. Antes se aceptaba la baja ajena. Ahora devuelve 403.
- test_signature, test_password y test_even_super_admin comprueban firma en disco simulado, validación de contraseña, confirmación y persistencia del hash. Antes se aceptaba cambiar la contraseña de otro usuario. Se conserva users.edit y se exige titularidad incluso para Super Admin.
- test_status exige users.edit y pertenencia vigente. Antes se podía modificar un miembro externo. Ahora se devuelve 404 para vínculos ajenos o de baja. Se comprueba el acceso tras cambiar de empresa.
- test_global_gallery reproduce la colisión del nombre de archivo. Nuevos archivos con UUID, sin renombrar históricos. Se verifican límite de tamaño, destacado por usuario, eliminación independiente por nombre e identificador y respuesta 404.
- test_local_user_deletion comprueba permiso y baja lógica de un usuario local no compartido y su contacto CRM.

## Decisiones y riesgos pendientes

La baja users.destroy conserva el efecto global. Puede eliminar lógicamente al usuario compartido y sus contactos CRM en otras empresas. Se documenta sin ejecutar ese escenario ni modificar la regla. La galería sigue siendo global sin permiso específico adicional. Las empresas vinculadas continúan visibles en la vista rápida. El estado se guarda en el maestro global aunque ahora se comprueba la pertenencia local. La eliminación de favoritos conserva GET y por tanto sigue siendo una operación con escritura mediante una petición de lectura.

## Regresión

- 12 casos nuevos con 135 aserciones. SQLite con observador de rutas, 347 de 348 pruebas superadas y 4.651 aserciones. Omitida la prueba de notas históricas por la nulabilidad del esquema.
- MySQL desechable, 348 de 348 superadas y 4.671 aserciones. Cierre verificado.
- Inventario de rutas sin diferencias. cobertura.tsv compara las 133 rutas con solo 401 de la fase anterior con 1.284 peticiones. Se incorporan 21 rutas autenticadas, incluidas nueve de método distinto de GET. Quedan 112 con solo 401, incluidas 37 de método distinto de GET.
- Sin pruebas visuales de navegador ni acceso a producción.
