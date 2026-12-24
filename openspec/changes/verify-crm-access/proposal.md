## Why
La fase 9.3 de refactor-laravel13-php84 requiere comprobar acceso efectivo y protección de escrituras.

## What Changes
Probar inicio de sesión estricto, límites de intentos, administración de usuarios y acceso a roles y permisos con datos sintéticos.

## Capabilities
### New Capabilities
- `crm-access-regression`: Autenticación y permisos de administración.

### Modified Capabilities
Ninguna. Se conservan los contratos existentes.

## Impact
Ejercitar rutas HTTP con middleware real y reCAPTCHA simulado. Comprobar cambios persistidos y denegaciones. Conservar configuración y reglas.

El responsable aprueba activar el límite de cinco fallos durante un minuto por correo e IP ya definido en LoginRequest.
