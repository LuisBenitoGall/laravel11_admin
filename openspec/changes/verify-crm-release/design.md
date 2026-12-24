## Context
El despliegue deberá reconstruir dependencias y compilaciones desde los bloqueos versionados.

## Goals / Non-Goals
Registrar pruebas, diferencias de rutas y capturas. Ensayar el retorno a Laravel 11 en local y preparar la entrega. No alterar datos de producción, interfaz ni reglas de negocio.

## Decisions
Usar copias aisladas y datos sintéticos. Bloquear la publicación si quedan incidencias sin evaluar.

## Risks / Trade-offs
Si el conjunto de dependencias no se puede instalar y probar, conservar el último bloqueo comprobado.

## Migration Plan
Probar en copia aislada y comparar resultados y capturas con la referencia anterior. Revertir reconstruyendo esa copia con los manifiestos previos.
