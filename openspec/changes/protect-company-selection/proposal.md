## Why
Durante verify-access-acceptance de refactor-laravel13-php84 se comprobó que la selección POST cambia la empresa sin token ni origen comprobado. El responsable autorizó retirar la excepción.

## What Changes
Restablecer la protección estándar de Laravel 13 en companies.select. Probar rechazo y selección legítima sin alterar autorización, URL ni controlador.

## Impact
Configuración web, ruta POST y regresión de sesión. El selector GET pendiente no cambia.
