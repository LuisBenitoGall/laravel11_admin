## Why
14.1.I.6.4 de refactor-laravel13-php84. La página de Agenda mezcla la conexión a Google con el calendario local.
## What Changes
Separar estado, acciones y presentación de Google Calendar. Verificar los contratos con transporte simulado y repetir la regresión del módulo.
## Impact
Agenda y pruebas locales. Conservar OAuth, rutas, permisos, sincronización del servidor y datos históricos.