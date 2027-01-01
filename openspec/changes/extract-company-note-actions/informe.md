# 14.1.I.7.3 — Acciones y presentación de notas de empresa

Base 33a2c703, rama refactor_laravel13. I.7.2 seguía en el árbol de trabajo. Se mantuvo separada. CompanyNotes conserva lectura, búsqueda y desplazamiento. useCompanyNoteActions mantiene un solo juego de estados de edición por panel. CompanyNoteCard conserva la estructura de la tarjeta y sus controles.

## Evidencia local

- Con CRM_BROWSER=chrome, node tests/Browser/company-note-actions.mjs pasó con CompanyNotes de 33a2c703 y con la extracción. Se verificaron cancelación, edición con HTML del editor real, fecha local, relevancia, reordenación al fijar, confirmaciones, archivo y eliminación. Una baja denegada con 403 conserva la tarjeta y muestra aviso. Se comprobaron nombres de ruta, métodos, ID y cuerpos enviados. La prueba adapta la exportación UMD de html-to-draftjs para esbuild. Simula Inertia, HTTP, confirmaciones y selector de fecha.
- node tests/Browser/company-notes.mjs pasó tras extraer. Cubre orden, filtro, recarga, contexto, concurrencia, paginación y reintento.
- En copia aislada sin entorno compartido y con servicios externos bloqueados, PHP 8.4 ejecutó vendor/bin/phpunit tests/Feature/CompanyWriteTest.php tests/Feature/ContactDataTest.php. MySQL 8.4 desechable pasó 19 pruebas y 438 aserciones. SQLite en memoria pasó 18 con 413 aserciones y omitió el histórico de usuario sin empresa por su esquema. CompanyWriteTest cubre escrituras permitidas y denegadas en notas de solo lectura y ajenas.
- Vite build y build --ssr completados en copia aislada. Persisten avisos de Sass, tamaño y resolución del logo en ejecución. OpenSpec estricto pasó 128 elementos.

Sin sesión real, regresión integral, cambios de servidor ni despliegue. Las acciones de usuario corresponden a I.7.4.
