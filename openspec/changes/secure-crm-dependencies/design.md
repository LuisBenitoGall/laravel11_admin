## Context
La candidata refactor-laravel13-php84 tiene avisos en los dos ecosistemas.

## Goals / Non-Goals
Auditar bloqueos completos y de producción, aplicar correcciones compatibles y registrar excepciones. No alterar datos de producción, interfaz ni reglas de negocio.

## Decisions
Resolver en copia aislada sin scripts de instalación. Conservar React, Bootstrap, Laravel 13 y los contratos de exportación, edición y navegación.

## Risks / Trade-offs
Si el conjunto de dependencias no se puede instalar y probar, conservar el último bloqueo comprobado.

## Migration Plan
Probar en copia aislada y comparar resultados y capturas con la referencia anterior. Revertir reconstruyendo esa copia con los manifiestos previos.
