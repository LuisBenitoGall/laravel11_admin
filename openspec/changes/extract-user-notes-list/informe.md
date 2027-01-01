# 14.1.I.7.2 — Lectura de notas de usuario

Base 33a2c703 en refactor_laravel13. Se extrajo useUserNotes. El panel se reinicia por empresa, ficha y actor. No se modificaron controladores, recursos, acciones ni permisos.

## Verificación local

- Orden, búsqueda, contexto y desplazamiento. Con CRM_BROWSER=chrome, ejecutar node tests/Browser/user-notes.mjs y node tests/Browser/company-notes.mjs. Ambos pasaron en Chrome con HTTP interceptado y datos sintéticos. Antes del cambio, al sustituir «lenta» por «vigente», no aparecía la nota 8 en cinco segundos. Ahora prevalece la consulta vigente. Se probaron también refresco, deduplicación y reentrada tras error.
- Filtro, paginación y aislamiento. Ejecutar vendor/bin/phpunit tests/Feature/CompanyWriteTest.php tests/Feature/ContactDataTest.php únicamente en copia aislada de pruebas con servicios externos bloqueados. PHP 8.4.27 y SQLite en memoria dieron 18 aprobadas, 413 aserciones y una omisión por la columna no anulable.
- Histórico. MySQL 8.4.3 desechable pasó 19 pruebas y 438 aserciones. Se comprobó la lectura desde dos empresas, paginación junto a una nota local fijada y seis denegaciones 403 sin cambios, también para Super Admin.
- Vite build y build --ssr completados en copia aislada. Persisten avisos de Sass, tamaño de paquetes y resolución del logo en ejecución. OpenSpec estricto pasó 127 elementos.

La prueba de navegador no usa sesión real. El recurso no distingue históricos en React. Sus controles siguen sujetos a las denegaciones del servidor. Quedan las acciones y presentación de empresa en I.7.3 y de usuario en I.7.4. No se ejecutó una regresión integral de rama.
