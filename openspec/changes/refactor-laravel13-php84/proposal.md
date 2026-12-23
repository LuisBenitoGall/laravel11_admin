## Why

El CRM en producción parte de Laravel 11.48.0. El bloqueo actual de Composer admite PHP 8.4.27, pero varias dependencias excluyen Laravel 13. La prueba E2E existente solo comprueba que aparece el formulario de acceso. Necesitamos una referencia verificable antes de modificar el entorno de ejecución.

## What Changes

- Definir cómo comparar cada etapa con el comportamiento de partida en el commit `749e4636`.
- Preparar pruebas aisladas y separar los defectos previos de las regresiones.
- Migrar por etapas a PHP 8.4, Laravel 12, una combinación compatible de Inertia y Laravel 13. Mantener React 18 y Bootstrap 5 salvo incompatibilidad demostrada y revisada.
- Definir criterios de aceptación y reversión. Esta propuesta documental no ejecuta la migración.

## Capabilities

### New Capabilities

- `crm-upgrade-parity`: comprobación reproducible de equivalencia funcional, visual y de datos en cada etapa.

### Modified Capabilities

Ninguna. Siguen vigentes los contratos de los módulos existentes.

## Impact

Las futuras implementaciones afectarán a Composer, npm, middleware, cliente y SSR de Inertia, pruebas y configuración local. No se prevén cambios de esquema, rutas públicas, interfaz ni reglas de negocio. Cualquier necesidad de cambiar esos contratos se documentará y revisará por separado.
