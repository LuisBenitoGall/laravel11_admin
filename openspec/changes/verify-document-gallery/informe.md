# Fase 9.3.5 · Galería y archivos privados

Base 739bedf1 de refactor_laravel13. Laravel 13.49, PHP 8.4. Pruebas sobre copia aislada con datos sintéticos. Se verificó por hash la coincidencia del controlador, la vista y las pruebas.

## Evidencia

- SQLite en memoria y MySQL desechable completaron por separado 214 pruebas con 1.339 aserciones y sin fallos. El servidor MySQL de pruebas se cerró.
- Siete casos nuevos en tests/Feature/DocumentGalleryTest.php. Se cubren las nueve rutas sin permisos, filtros combinados, orden y paginación, carga mixta, límites de lote y tamaño, descarga PDF y contenido, vista previa Office, archivos ausentes, edición de metadatos, baja lógica, miniaturas y edición de imágenes. DocumentCompanyContextTest comprueba el cambio de empresa. Las pruebas existentes incluyen el aislamiento de Super Admin.
- Antes de la corrección, tras reducir una imagen de 120 × 80 a 60 × 40, la ficha conservaba los valores iniciales. Ahora se comprueban dimensiones y bytes contra el archivo tras reducir y recortar a 30 × 20. No se recalculan imágenes antiguas.
- La ficha añadía el origen del navegador a una URL ya absoluta de Ziggy. Ahora usa un único enlace autenticado. En Chrome local, tras un reintento de acceso por tiempo de espera, se seleccionó galeria935.pdf y se verificó la igualdad de la dirección mostrada y la copiada a un portapapeles simulado. La petición devolvió HTTP 200 y los bytes esperados sin errores JavaScript. [Captura](galeria.png).
- Compilaciones Vite de cliente y SSR correctas en la copia y el proyecto. Renderizado SSR de prueba con respuesta 200. Persisten siete avisos de recursos sin resolver en el cliente.

## Reproducción y límites

En una copia aislada configurada para pruebas, ejecutar vendor/bin/phpunit --filter Document y después la suite completa en cada motor. Para comprobar el panel, seleccionar un PDF sintético, copiar la dirección y abrirla en la misma sesión. El enlace exige permiso y empresa activa. No se creó acceso público.

Se conserva el 403 para documentos ajenos y 404 para ausentes. document-gallery-multi-company admite 403, mientras que los escenarios de metadatos y descarga indican 404 para ajenos. Queda pendiente armonizar la documentación. No se probaron discos remotos ni trabajadores de cola reales. La comprobación de navegador se centró en la selección y la copia del enlace. La edición y las descargas se probaron por HTTP.

Sin migraciones de aplicación, despliegues ni cambios en rutas o permisos. Para revertir, recuperar el código de la fase anterior y recompilar cliente y SSR. Esto no revierte ediciones de archivos realizadas por usuarios.
