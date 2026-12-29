## Why
En 13.6, trece nombres ausentes de Ziggy impidieron renderizar el panel. Fase 13.6.A de stabilize-crm-release vinculada a refactor-laravel13-php84.
## What Changes
Comprobar el nombre antes de generar cada enlace dinámico del menú lateral.
## Impact
Solo Sidebar. Conservar los destinos registrados, incluso los incompletos. Sin cambios en rutas, permisos, datos ni respuesta del servidor.
