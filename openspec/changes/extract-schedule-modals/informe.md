# 14.1.I.6.2 — Menú y modales de Agenda

Base e50a5b90 en refactor_laravel13. ScheduleSidebar conserva el marcado y las condiciones de visibilidad del menú. useScheduleModals gestiona apertura, cierre, confirmación de baja y recargas. ScheduleModals monta únicamente el formulario activo. Cambiar de empresa o usuario desmonta los formularios locales y descarta el borrador. El diálogo de Google y la navegación siguen en Index.

La prueba inicial reprodujo que guardar usuarios autorizados dejaba abierto su formulario. Ahora se cierra al confirmar el guardado y se conserva si falla. La agenda se recarga mediante schedules y los eventos mediante la consulta vigente.

EventFormModal toma el intervalo de FullCalendar. Las franjas con hora se envían en ISO. En día completo el último día visible está incluido y el servidor recibe la fecha local siguiente como fin exclusivo. Se usa aritmética de días de calendario para no depender de jornadas de 24 horas. No se modifican registros históricos ni la API.

## Reproducción

Desde la raíz, con Chrome y las dependencias del proyecto disponibles, en PowerShell

    $env:CRM_BROWSER='chrome'
    node tests/Browser/schedule-selection.mjs

Playwright intercepta las solicitudes antes de abrir el origen sintético de loopback. Monta React, FullCalendar, los tres formularios y useForm de Inertia. Simula layout, sesión, traducciones, confirmaciones, transporte de Inertia y HTTP. El escenario cubre los permisos declarados del menú, cancelación, creación, edición, baja tras confirmar, error y éxito de autorizaciones, contexto, intervalo marcado, duración mínima, fechas pasadas, ausencia de agendas, edición y recarga en la misma vista. Verifica del 10 al 12 inclusive y las transiciones de marzo y octubre de 2031 en Europe/Madrid. Pasaron también los casos de selección y concurrencia de I.6.1.

En la copia desechable de laravel11_admin con PHP 8.4, sin .env ni caché de configuración, APP_ENV=testing, SQLite en memoria y conexiones externas bloqueadas

    php vendor/bin/phpunit --do-not-cache-result tests/Feature/ScheduleCalendarTest.php tests/Feature/ScheduleEventValidationTest.php

21 pruebas y 142 aserciones sin fallos. El caso nuevo verifica que altas y ediciones conservan los límites a medianoche. Google simulado. No se ejecutó la suite integral, MySQL ni una sesión de navegador contra Laravel.

Compilación Vite de cliente y SSR correcta en copia privada con los mismos archivos de aplicación. Avisos de Sass, paquetes grandes y resolución en ejecución del logotipo logo-rft-landscape.jpg, cuya existencia se comprobó. Sintaxis PHP, git diff --check y OpenSpec estricto global correctos con 123 elementos. Siguiente subfase I.6.3, navegación y fechas del calendario.