## Why
La auditoría de refactor-laravel13-php84 detectó que el panel devuelve una respuesta SSR inválida en Node.
## What Changes
Separar la ejecución de Bootstrap dependiente del DOM del renderizado de servidor en la fase 9.5.1.
## Capabilities
### New Capabilities
- `panel-ssr`: renderizado e hidratación del panel.
## Impact
Panel y navegación compartida. Sin cambios de rutas, permisos, dependencias ni diseño.
