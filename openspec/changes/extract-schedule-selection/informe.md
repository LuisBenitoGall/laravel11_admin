# 14.1.I.6.1 — Selección y eventos

Base 895909db en refactor_laravel13. Index conserva el calendario, botones, modales y las llamadas a Google. useScheduleSelection distingue empresa y usuario con la clave anterior, conserva por orden los identificadores únicos visibles y espera a leer cada clave antes de escribir. Las preferencias inválidas producen una selección vacía. Si falla el almacenamiento se mantiene la selección en memoria.

useScheduleEvents consulta por intervalo ISO y selección, cancela solicitudes obsoletas y liga la respuesta a la consulta vigente. Una selección vacía no solicita eventos. Se mantienen los puntos de recarga al guardar o sincronizar. Se descartan los eventos anteriores mientras llega el nuevo resultado.

## Reproducción y alcance

En PowerShell desde la raíz con Chrome instalado y las dependencias del proyecto disponibles, ejecutar:

    $env:CRM_BROWSER='chrome'
    node tests/Browser/schedule-selection.mjs

Playwright intercepta todas las peticiones antes de abrir el origen sintético de loopback. Monta Index con React y FullCalendar reales. Simula layout, Inertia, sesión, traducciones, modales y respuestas HTTP. Antes y después pasaron los controles por capacidades de propietario, editor y lector, carga inicial, cambio de selección en la semana, intervalo y vaciado. Tras las correcciones se verificaron también cambio de empresa y usuario sin desmontar, preferencias dañadas, duplicados, retirada de acceso, respuestas antiguas tras navegación, cambio de empresa y desmarcado, error HTTP vigente y recuperación.

En copia privada sin .env ni caché de configuración, APP_ENV=testing, SQLite en memoria, correo y colas simulados y conexiones externas bloqueadas:

    php vendor/bin/phpunit --do-not-cache-result tests/Feature/ScheduleCalendarTest.php tests/Feature/ScheduleEventValidationTest.php

Antes y después pasaron 20 pruebas y 135 aserciones, incluido Google simulado. No hubo servicios reales ni sesión autenticada contra un servidor web. No se ejecutó la regresión integral de rama.

En la copia se ejecutaron vite build y vite build --ssr. La primera compilación necesitó copiar Bootstrap ya instalado por una ruta SCSS relativa. Ambas compilaciones finales pasaron con los mismos tres archivos de aplicación que el árbol de trabajo. Avisos de Sass, tamaño de paquetes y resolución en ejecución de /img/logo/logo-rft-landscape.jpg, existente y versionado. OpenSpec estricto global con 122 elementos válidos y git diff --check correcto.

Las subfases siguientes están descritas en design.md. La primera pendiente es I.6.2, menú y modales.