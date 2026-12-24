## Context
Composer omite dos clases y Vite advierte sobre activos del tema en refactor-laravel13-php84.

## Goals / Non-Goals
Alinear rutas PSR-4 sin activar políticas ni completar funciones. Revisar dependencias de desarrollo y activos. No alterar datos de producción, interfaz ni reglas de negocio.

## Decisions
Conservar los espacios de nombres y permisos efectivos. Comparar resolución de políticas, rutas, pruebas y compilación antes y después.

## Risks / Trade-offs
Si el conjunto de dependencias no se puede instalar y probar, conservar el último bloqueo comprobado.

## Migration Plan
Probar en copia aislada y comparar resultados y capturas con la referencia anterior. Revertir reconstruyendo esa copia con los manifiestos previos.
