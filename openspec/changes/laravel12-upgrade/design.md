## Context
Etapa 6 de refactor-laravel13-php84. La versión intermedia permite aislar los cambios del framework.

## Goals / Non-Goals
Resolver Laravel 12 y sus dependencias necesarias con Carbon 3, PHPUnit 11 e Inertia 1. No alterar datos de producción, interfaz ni reglas de negocio.

## Decisions
Limitar los cambios de Composer, excluir scripts de instalación y comprobar permisos, documentos, fechas, rutas y formularios antes de pasar a Inertia.

## Risks / Trade-offs
Si el conjunto de dependencias no se puede instalar y probar, conservar el último bloqueo comprobado.

## Migration Plan
Probar en copia aislada y comparar resultados y capturas con la referencia anterior. Revertir reconstruyendo esa copia con los manifiestos previos.
