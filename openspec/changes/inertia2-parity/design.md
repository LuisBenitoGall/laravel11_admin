## Context
La fase 7 de refactor-laravel13-php84 requiere un adaptador compatible con Laravel 13. Hay 17 importaciones de la biblioteca antigua.

## Goals / Non-Goals
Actualizar ambos adaptadores a 2.x y usar el router del adaptador React. Mantener React, Bootstrap y el aspecto actual. No alterar datos de producción, interfaz ni reglas de negocio.

## Decisions
Probar recargas parciales asíncronas, idioma, salida y rutas del panel. Validar compilaciones cliente y SSR en la copia de Laravel 12.

## Risks / Trade-offs
Si el conjunto de dependencias no se puede instalar y probar, conservar el último bloqueo comprobado.

## Migration Plan
Probar en copia aislada y comparar resultados y capturas con la referencia anterior. Revertir reconstruyendo esa copia con los manifiestos previos.
