## Context
Los contratos vigentes mezclan plantillas históricas, deltas archivados y formatos de requisitos distintos.
## Goals / Non-Goals
Hacerlos legibles por OpenSpec sin redefinir permisos ni reglas de negocio.
## Decisions
Editar directamente los documentos canónicos para correcciones de formato y propósito. Mantener el detalle de las reglas y los escenarios originales, sin archivar cambios de migración.
## Risks / Trade-offs
La validación sintáctica no resuelve divergencias con la aplicación. Contrastar el diff con las versiones previas.
## Migration Plan
Verificar el conjunto en modo estricto y revisar solo los archivos de esta fase. Revertir únicamente los ajustes documentales si se detecta pérdida de contenido.
