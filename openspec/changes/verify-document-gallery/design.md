## Context
Se contrastan las cinco especificaciones document-gallery con las rutas del panel y las pruebas de cambio de empresa.

## Goals / Non-Goals
Verificar comportamiento HTTP, Inertia y almacenamiento. No publicar archivos ni modificar permisos o diseño.

## Decisions
Usar UUID, dos empresas, permisos explícitos, discos simulados y datos sintéticos. Mantener el 403 para documentos ajenos que admite document-gallery-multi-company y el 404 para ausentes. Las especificaciones de metadatos y descarga indican 404 también para ajenos. Registrar la diferencia sin redefinir el contrato.

## Risks / Trade-offs
Un disco simulado no comprueba permisos del servidor de producción. La cola simulada se complementa con ejecución local del trabajo de variantes.

## Migration Plan
Ejecutar pruebas aisladas en SQLite y MySQL. Revertir los cambios de esta fase desde la referencia 739bedf1 si fuera necesario.
