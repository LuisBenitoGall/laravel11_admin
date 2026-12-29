## Why
La fase 12.2 de refactor-laravel13-php84 debe distinguir los controles de sesión y CSRF del servidor web de la simulación habitual de PHPUnit.

## What Changes
Verificar acceso, CSRF, permisos, cambio de empresa y revocación en una copia sintética, con evidencia de navegador, servidor y pruebas automatizadas.

## Impact
Aceptación de los flujos de define-crm-acceptance. Sin habilitar el selector GET pendiente ni modificar producción.
