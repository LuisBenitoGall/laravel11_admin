# Fase 12.2 — Acceso y aislamiento de empresa

Base 8255bf7b de refactor_laravel13, con la [corrección del selector](../protect-company-selection/informe.md). Aceptación local de los escenarios comprobados. Las 65 rutas incompletas y los nueve listados 501 siguen separados. Sin autorización de despliegue.

## Reproducción en entorno desechable

1. Usar una copia sin archivo de entorno ni configuración cacheada, PHP 8.4 en modo testing, clave efímera, SQLite privada, sesión y caché de archivo privadas. Verificar conexión antes de crear tablas. Alinear Playwright y servidor PHP en 127.0.0.1:18764. Desactivar SSR, bloquear red externa y simular correo, notificaciones y colas.
2. Crear un usuario ordinario con acceso a marketing sin edición, vinculado a A, y campañas de A y B. Comprobar invitado 401 y POST de acceso sin origen verificado con token ausente o inválido 419. Entrar por el formulario real de Chromium con autenticación no estricta. Verificar renovación del token, redirección de Inertia por refresh-session y panel 200. El token previo falla al cerrar sesión (419).
3. Añadir la vinculación a B tras el acceso. Leer A (200), denegar B y edición (403). Probar por HTTP el selector sin origen verificado según el informe de corrección. Tras cambiar a B, A devuelve 403 y B devuelve 200.
4. Volver a A y pasar a B desde la página mediante fetch con X-XSRF-TOKEN, siguiendo redirecciones hasta 200 y comprobando la campaña local. Revocar B en la copia. La siguiente consulta redirige (302) y A devuelve 401, sin selección automática.

[Resultados de navegador y cliente HTTP](navegador.tsv). Sin errores JavaScript. Se bloquearon ocho peticiones externas. La consulta auxiliar de recordatorios de empresa devolvió 403 con este perfil. Queda sin comprobar el acceso positivo a esos recordatorios. No se pulsó el modal de selección ni se probaron proveedores reales. El selector inicial companies.select-form para varias empresas sigue pendiente.

## Regresión

En copias aisladas, con red externa bloqueada, ejecutar vendor/bin/phpunit --do-not-cache-result mediante PHP 8.4. Para repetir la selección añadir --filter 'CompanySessionTest|AdminAccessTest|AuthenticationTest|EnsureUserIsAdminTest|ProductCompanyContextTest|DocumentCompanyContextTest|MarketingCampaignTest|SharedUserDeletionTest|RouteContractsTest'.

- Selección SQLite en memoria con permisos, Super Admin, segundo factor, límite de intentos y revocación. Pasaron 57 pruebas con 616 aserciones.
- MySQL desechable, cerrado tras la ejecución. Pasaron 454 pruebas con 7026 aserciones.
- SQLite en memoria. Pasaron 453 de 454 con 7006 aserciones. ContactDataTest omite las notas históricas sin empresa porque la migración solo admite ese nulo en MySQL. El caso pasó en MySQL.
- Inventario de 488 rutas idéntico al de 12.1. El inventario no mide exclusiones de middleware. Frente al registro HTTP de 11.10 se pasó de 1838 a 1842 respuestas. Solo se añadieron los cuatro POST del selector (419, 419, 403, 302).
