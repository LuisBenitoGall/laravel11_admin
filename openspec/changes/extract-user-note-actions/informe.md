# 14.1.I.7.4 — Notas de usuario

Base local 33a2c703 con I.7.2 e I.7.3 en el árbol de trabajo. Se extrajeron useUserNoteActions y UserNoteCard sin alterar las rutas, recursos ni permisos. El panel conserva la lectura y el contexto. Las pruebas de acciones comparten un escenario para ambos modelos.

## Evidencia

- Con CRM_BROWSER=chrome, ejecutar node tests/Browser/user-note-actions.mjs antes y después de la extracción con el escenario nuevo. Pasaron la cancelación, edición HTML, fecha local, relevancia, fijación, archivo, baja y rechazo 403 con aviso y tarjeta visible. Se usó el editor real y se simularon HTTP, Inertia, selector de fecha y confirmación.
- Pasaron también node tests/Browser/company-note-actions.mjs, node tests/Browser/company-notes.mjs y node tests/Browser/user-notes.mjs. Se cubrieron ambos listados, cambios de contexto, filtro, recarga, orden, concurrencia y reintento.
- En copia aislada con servicios externos bloqueados, PHP 8.4 ejecutó vendor/bin/phpunit tests/Feature/CompanyWriteTest.php tests/Feature/ContactDataTest.php. MySQL 8.4 desechable pasó 19 pruebas y 438 aserciones. SQLite en memoria pasó 18 con 413 aserciones y omitió la prueba histórica por no admitir empresa nula en su esquema.
- En MySQL se comprobó visibilidad desde dos empresas, paginación y seis denegaciones 403 sin cambios de atributos, incluso para Super Admin. UserNoteResource no distingue históricos en el navegador. Los controles permanecen visibles.
- Vite build y build --ssr completados en copia aislada. Persisten avisos de Sass, tamaño de paquetes y resolución del logo en ejecución. OpenSpec estricto pasó 129 elementos.

Regresión limitada al ámbito de notas, sin sesión real ni despliegue. La consolidación de código React compartido queda para 14.1.J.
