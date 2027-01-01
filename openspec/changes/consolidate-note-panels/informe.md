# 14.1.J — Consolidación de notas

Base b909ac91 de refactor_laravel13. Las dos entradas conservan sus propiedades públicas y declaran rutas, claves de error, textos de respaldo, clase de desplazamiento y autor. NotesPanel, NoteCard, useNotes y useNoteActions comparten código sin compartir estado. El diagnóstico de consola de cada escritura identifica la ruta fallida. No se modificaron widgets, servidor ni estilos.

Los ocho archivos React originales sumaban 1657 líneas. Las dos entradas y cuatro archivos compartidos suman 893. No quedan referencias a los seis módulos sustituidos en resources/js ni tests.

## Comprobaciones

- Autor y errores. Con CRM_BROWSER=chrome, ejecutar node tests/Browser/user-note-actions.mjs y node tests/Browser/company-note-actions.mjs. Ambos pasaron antes y después con propietario y autor distintos y traducciones distintas para el rechazo de baja.
- Acciones. Los dos escenarios comprobaron edición HTML, cancelación, fecha, relevancia, fijación, archivo, eliminación y 403. Editor real con Inertia, selector de fecha, confirmación y HTTP simulados.
- Lectura. Pasaron node tests/Browser/company-notes.mjs y node tests/Browser/user-notes.mjs con cambios de contexto, filtro, recarga, orden, concurrencia, paginación y reintento.
- Acceso. En copia aislada con servicios externos bloqueados, PHP 8.4 ejecutó vendor/bin/phpunit tests/Feature/CompanyWriteTest.php tests/Feature/ContactDataTest.php. MySQL 8.4 desechable pasó 19 pruebas y 438 aserciones, incluido el histórico sin empresa y sus seis denegaciones. SQLite en memoria pasó 18 con 413 aserciones y omitió ese caso por su esquema.
- Compilación. Vite build y build --ssr finalizaron en copia aislada sin los seis módulos anteriores. Persisten avisos de Sass, resolución de logo y tamaño de paquetes. OpenSpec estricto pasó 130 elementos.

Pruebas acotadas a notas. Sin sesión autenticada real, regresión integral ni despliegue.
