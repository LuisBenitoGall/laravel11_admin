# 14.1.I.6.4 — Integración de Google Calendar y cierre de Agenda

Base 4a18348d en refactor_laravel13. Index pasa de 369 a 163 líneas. useGoogleCalendar aísla operaciones y estado por empresa y usuario, GoogleCalendarModal presenta el formulario y useGoogleCalendarLabels limita el respaldo español a esta integración cuando el idioma es catalán. Se completaron las claves de Google en español e inglés.

El cambio de contexto limpia la ficha e invalida confirmaciones y respuestas pendientes. Cancelar la espera en el navegador no revierte operaciones ya aceptadas por el servidor. Un fallo de estado o desconexión conserva el último estado confirmado y bloquea los botones hasta reabrir y obtener una respuesta válida. Un 409 conserva la última fecha y permite reintentar. Al completar la sincronización se actualizan estado y eventos. No se modificaron rutas, permisos ni servicios PHP.

## Reproducción del módulo

En PowerShell desde la raíz, con dependencias instaladas y Chrome disponible

    $env:CRM_BROWSER='chrome'
    node tests/Browser/schedule-selection.mjs

La prueba invoca schedule-google.mjs. Playwright intercepta toda la red desde un origen sintético de loopback. Monta React, FullCalendar, formularios y useForm de Inertia con sesión, layout, confirmación y transporte simulados. Pasaron selección, concurrencia, permisos de controles, modales, intervalos, fechas de cambio horario, navegación e idiomas. Se verificaron también los avisos sin estado previo y con estado conocido, reintento tras 409, recarga del intervalo, bloqueo durante sincronización, desconexión fallida y correcta, confirmación invalidada, respuestas tardías de estado y sincronización, correo informativo, Gmail y redirección OAuth interceptada sin identificadores. La comprobación de reapertura espera la respuesta HTTP para distinguirla del estado ya visible.

En copia privada sin .env ni caché de configuración, APP_ENV=testing, servicios simulados, conexiones externas bloqueadas y claves efímeras, ejecutar primero con SQLite en memoria y después con MySQL 8.4.3 exclusivo en loopback, comprobando el directorio desechable antes de crear el esquema.

    php vendor/bin/phpunit --do-not-cache-result tests/Feature/ScheduleCalendarTest.php tests/Feature/ScheduleEventValidationTest.php

| Motor | Antes | Después |
| --- | --- | --- |
| SQLite | 21 pruebas y 142 aserciones | 21 pruebas y 142 aserciones |
| MySQL | 21 pruebas y 142 aserciones | 21 pruebas y 142 aserciones |

Sin fallos ni omisiones. Se cubren roles, pertenencia, eventos y validación, autorización OAuth, sincronización de propietario y editor, exclusión de lectores, colisiones y fallos remotos. Instancia privada cerrada.

Cliente y SSR compilados en copia aislada con Vite. Hashes de los seis archivos de aplicación y traducciones verificados. OpenSpec estricto global con 125 elementos y git diff --check correctos. Persisten avisos de Sass, paquetes grandes y resolución en ejecución del logotipo ya existente. El empaquetado de la prueba identifica claves duplicadas anteriores de contactos, contenidos y proveedores en lang/es.json. No se tocaron esas entradas.

No se ejecutó una sesión autenticada contra Laravel, OAuth real ni la regresión integral de toda la rama. Las cuatro subfases de I.6 quedan verificadas en local. Próxima propuesta I.7, notas de empresas y usuarios.