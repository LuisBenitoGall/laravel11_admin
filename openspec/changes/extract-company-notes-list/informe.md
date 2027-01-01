# 14.1.I.7.1 — Lectura de notas de empresa

Base 464b3c73 en refactor_laravel13. CompanyNotes pasa de 826 a 699 líneas. useCompanyNotes concentra la búsqueda con 400 ms de espera, paginación, observación del contenedor y orden estable. La prioridad sigue siendo fijación y fecha de creación descendente. El mismo orden se usa al fijar. No se modifican PHP de aplicación, rutas, permisos ni esquema.

Al cambiar de empresa activa, ficha o usuario se reinicia el panel local. Un refreshKey nuevo conserva la búsqueda de esa ficha. Se cancelan las lecturas anteriores y se ignoran sus resultados. Se mantiene una fila por ID y se respeta la posición recibida en empates. El observador conserva la página cuando falla la ampliación y permite reintentar al volver al final. Ante la ausencia de error_cargando_notas_empresa se utiliza la traducción existente data_error.

## Evidencia reproducible

En PowerShell desde la raíz con Chrome y las dependencias disponibles

    $env:CRM_BROWSER='chrome'
    node tests/Browser/company-notes.mjs

Se montó CompanyNotes en Chrome con React e IntersectionObserver reales, sesión y respuestas sintéticas. Playwright intercepta todas las peticiones antes de abrir el origen de loopback. Antes y después pasaron el orden, la segunda página, el filtro recortado y la limpieza. Tras la extracción se comprobaron también búsquedas y recargas solapadas, cambio de ficha, empresa y usuario, duplicados, empates, error de segunda página, conservación de filas y reintento al salir y volver a entrar en el final de la lista.

En copia privada sin .env ni caché de configuración, APP_ENV=testing, PHP 8.4, servicios simulados y conexiones externas bloqueadas, ejecutar con SQLite en memoria y MySQL 8.4.3 en instancia exclusiva de loopback con directorio verificado

    php vendor/bin/phpunit --do-not-cache-result --display-skipped tests/Feature/CompanyWriteTest.php tests/Feature/ContactDataTest.php

CompanyWriteTest comprueba denegación, nota sobre otra empresa, aislamiento, exclusión de archivadas y eliminadas, orden, título, cuerpo, etiquetas y paginación. MySQL completó 18 pruebas y 417 aserciones. SQLite completó 17 con 397 aserciones y omitió el caso histórico de UserNote por la nulabilidad del esquema, cubierto en MySQL. Instancia privada cerrada.

Vite de cliente y SSR correctos. Persisten los avisos previos de Sass, paquetes grandes y resolución en ejecución del logotipo. Archivos de aplicación y prueba PHP verificados contra la copia. OpenSpec estricto global con 126 elementos válidos y git diff --check sin errores.

## Límites

El servidor mantiene la paginación por desplazamiento. Si cambian las filas entre consultas puede faltar alguna hasta refrescar. La deduplicación del cliente no garantiza una instantánea del servidor. Sin sesión web real ni regresión de toda la rama. Siguen pendientes I.7.2 a I.7.4 según design.md.