## Why
La fase 9.3.8 de refactor-laravel13-php84 debe verificar las seis entradas de WordPress sin contactar con terceros. Los slugs de listas son únicos por empresa y la newsletter anterior intenta duplicar miembros al recibir otro envío.

## What Changes
Limitar contactos y listas a la empresa 1, mantener un vínculo por usuario y lista, y agrupar en transacción los datos de cada envío. Conservar los campos, respuestas e idiomas existentes.

## Capabilities
### New Capabilities
- `external-forms-regression`: Regresión de formularios externos.
### Modified Capabilities
Se conserva wp-newsletter-form.

## Impact
Controlador de WordPress y pruebas de API. Sin migraciones, cambios de rutas ni de autenticación.
