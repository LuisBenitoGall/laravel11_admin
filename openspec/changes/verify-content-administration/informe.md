# Fase 10.13 · Contenidos y ayuda

Base 7fae1580 de refactor_laravel13. Cambio vinculado a refactor-laravel13-php84.

## Comportamiento verificado

Las ocho pruebas de ContentAdministrationTest usan empresas sintéticas y un directorio de almacenamiento simulado. No se toca el archivo versionado storage/json/contents.json.

- test_permissions_and_settings_are_required_for_panel_changes verifica denegaciones, redirección sin módulo y conservación de datos y archivo.
- test_creation_and_filtered_export_use_the_current_global_catalog cubre alta y filtros de nombre, código y fechas, autor, cambio de estado y exportación inmediata antes y después de cambiar de empresa. El catálogo es global. La nueva ruta GET contents.filtered-data usa settings y contents.index, devuelve la colección contents sin caché y es el único cambio del inventario de rutas.
- test_native_translations_dates_and_full_replacement comprueba fechas ISO, atributos de Inertia, edición y consulta por código. El modelo guarda mapas JSON para título, extracto, etiquetas y cuerpo. Se conserva el formato de cada valor recibido, incluido el texto JSON de las etiquetas que envía React. Se sustituyen los tres idiomas y omitir el estado desactiva la ficha.
- test_legacy_fields_read_without_rewriting_until_edited verifica la lectura de cadenas PHP serializadas sin permitir clases y el idioma alternativo. Abrir la ficha no migra datos. Guardarla reemplaza las traducciones por mapas JSON.
- test_help_distinguishes_absence_from_damage cubre ausencia de archivo, catálogo vacío, código ausente o inactivo (404) y JSON roto (500). La ayuda solo requiere autenticación. Por decisión expresa no filtra por fechas. Se retiró el registro de contenido completo en el log.
- test_logical_deletion_and_normalized_names_remain_reserved comprueba las reservas independientes de código y slug tras baja lógica, el rechazo de duplicados y el 404 al cambiar el estado de una baja.
- test_types_and_invalid_publication_dates cubre los extremos 0 y 255, tipos inválidos y fechas inexistentes, incompletas o invertidas. El formulario sigue ofreciendo 1 y 2.
- test_failed_publication_preserves_previous_file_and_database fuerza cuatro errores 500 al sustituir el JSON en alta, edición, estado y baja. Se comprueba reversión SQL, archivo anterior, caché y limpieza de temporales.

## Reproducción y alcance

En copia desechable con PHP 8.4 y Laravel 13, entorno testing, sin configuración cacheada, correo, sesión y caché en memoria y comunicaciones externas bloqueadas, ejecutar php vendor/bin/phpunit --filter ContentAdministrationTest y después php vendor/bin/phpunit con cada conexión aislada.

- SQLite en memoria. 8 pruebas específicas y 153 aserciones. Suite completa con 397 superadas, una omisión conocida de notas históricas y 5506 aserciones.
- MySQL 8.4. 398 pruebas superadas, 5526 aserciones. Se verificaron el directorio desechable y el cierre del proceso y puerto.
- OpenSpec estricto global, 65 elementos válidos. Sintaxis PHP y git diff --check correctos.
- cobertura.tsv compara las 45 rutas pendientes y añade la exportación nueva. Entre las 1559 solicitudes observadas en SQLite hay ocho rutas anteriores que superan la cobertura exclusiva de 401. Quedan 37, de las que dos no admiten GET. Los 500 registrados corresponden a los fallos simulados y al JSON corrupto.

La sustitución usa un temporal en el mismo directorio y se ejecuta antes del commit SQL. No existe atomicidad distribuida entre disco y base. Un fallo de commit posterior al reemplazo o escrituras simultáneas podrían requerir regenerar el catálogo. No se simuló concurrencia ni se probó la interfaz en navegador. No se activaron las imágenes comentadas ni la recarga histórica desde JSON. Sin despliegue.
