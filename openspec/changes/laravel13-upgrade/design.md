## Context
Etapa 8 de refactor-laravel13-php84. La combinación PHP 8.4 e Inertia 2 debe admitir el framework objetivo.

## Goals / Non-Goals
Resolver Laravel 13, Tinker 3 y PHPUnit 12 con los cambios de dependencias imprescindibles. Mantener React 18 y Bootstrap 5. No alterar datos de producción, interfaz ni reglas de negocio.

## Decisions
Revisar restricciones de permisos, traducciones y herramientas. Comparar contratos de rutas, ficheros, autenticación, caché y colas. Instalar sin ejecutar scripts externos.

## Risks / Trade-offs
Si el conjunto de dependencias no se puede instalar y probar, conservar el último bloqueo comprobado.

## Migration Plan
Probar en copia aislada y comparar resultados y capturas con la referencia anterior. Revertir reconstruyendo esa copia con los manifiestos previos.
