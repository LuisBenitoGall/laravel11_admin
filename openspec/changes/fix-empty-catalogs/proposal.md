## Why
La verificación 13.6.5 detectó pérdidas de 92 identidades bancarias y 22 códigos de divisa en MySQL y fallos de inicialización en SQLite.
## What Changes
Corregir la carga inicial de ambos catálogos y comprobar integridad, acceso y exportación. Fase 13.6.6 de stabilize-crm-release y refactor-laravel13-php84.
## Impact
Modelos Bank y Currency y pruebas de catálogos financieros. Sin migraciones, cambios de JSON ni reparación masiva de instalaciones existentes.
