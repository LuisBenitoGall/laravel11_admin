# 14.1.I.6.3 — Navegación y fechas

Base 48d99ae3 en refactor_laravel13. ScheduleNavigation presenta las cuatro vistas y los desplazamientos. datesSet actualiza juntos el tipo de vista, la fecha de inicio del periodo principal y el intervalo visible. Se retiran tres temporizadores de 100 ms y el estado de vista duplicado.

El mes usa currentStart, incluso con días adyacentes visibles. En Semana y Lista se resta un día natural al límite exclusivo solo para el título. Antes de corregir, Chrome confirmó que la semana del 29 de febrero de 2024 terminaba en pantalla el 4 de marzo. Ahora muestra el 3 y la consulta sigue terminando el 4.

Se conservan los textos del CRM disponibles en español e inglés. FullCalendar aporta Sig en español, las indicaciones Previous y Next con la vista en inglés y los controles en catalán, incluida Agenda para la lista. No se crea un catálogo catalán ni se traducen otras pantallas.

## Evidencia reproducible

Con las dependencias del proyecto y Chrome instalado, desde la raíz en PowerShell

    $env:CRM_BROWSER='chrome'
    node tests/Browser/schedule-selection.mjs

Pasaron las 12 combinaciones de mes, semana, día y lista en es, ca y en. Se verificaron los siete controles, la vista activa, anterior, hoy, siguiente, títulos, selección y límites ISO de las consultas. Se incluyeron el 29 de febrero, el cambio de año, las semanas de 167 y 169 horas en Europe/Madrid y la navegación sin agendas seleccionadas. También pasaron los casos anteriores de selección, respuestas tardías y formularios.

La prueba monta React y FullCalendar reales con Playwright e intercepta las solicitudes. Utiliza las claves de navegación de los catálogos español e inglés. Simula sesión, transporte, layout y otros textos. No es una sesión autenticada contra un servidor ni una conexión a Google.

En la copia privada sin .env ni caché de configuración, APP_ENV=testing, SQLite en memoria y conexiones externas bloqueadas

    php vendor/bin/phpunit --do-not-cache-result tests/Feature/ScheduleCalendarTest.php tests/Feature/ScheduleEventValidationTest.php

21 pruebas, 142 aserciones sin fallos. Cliente y SSR compilados con Vite y hashes de los tres archivos de aplicación verificados. Persisten los avisos de Sass, paquetes grandes y resolución en ejecución del logotipo logo-rft-landscape.jpg, existente. OpenSpec estricto global con 124 elementos válidos y git diff --check correcto. No se ejecutaron MySQL ni la suite integral. Pendiente I.6.4, integración con Google y regresión de Agenda.