## Why
La fase 9.3.6 de refactor-laravel13-php84 requiere comprobar campañas y listas sin contactar con destinatarios reales.

## What Changes
Verificar flujos del panel, referencias empresariales, miembros y sincronización simulada con Brevo.

## Capabilities
### New Capabilities
- `marketing-regression`: Regresión de campañas y listas.
### Modified Capabilities
Se conserva marketing-lists-index-created-at.

## Impact
Controladores, validaciones, permisos y pruebas. Sin migraciones, envíos ni cambios de proveedor.
