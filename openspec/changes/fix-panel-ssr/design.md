## Context
Sidebar carga Bootstrap al evaluar el módulo y Node carece de document.
## Goals / Non-Goals
Restablecer SSR y conservar core/layout. Fuera de alcance la portada pública.
## Decisions
Cargar el paquete en cliente y verificar el cuerpo real de /render con datos sintéticos.
## Risks / Trade-offs
Comprobar la inicialización de Bootstrap y la hidratación tras separar la carga.
## Migration Plan
Recompilar cliente y SSR en copia aislada. Para revertir, restaurar fuentes y ambos artefactos anteriores.
