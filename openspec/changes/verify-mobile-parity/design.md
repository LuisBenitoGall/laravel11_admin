## Context
Se redimensionaba la ventana tras arrancar en escritorio.
## Goals / Non-Goals
Separar variabilidad del navegador de regresiones. Sin rediseñar ni traducir la interfaz.
## Decisions
Comparar dos cargas independientes por versión a 390 × 844, reloj fijo y recursos locales. Medir también desbordamientos.
## Risks / Trade-offs
Las respuestas sintéticas no representan todas las combinaciones de permisos y datos.
## Migration Plan
Usar solo copias aisladas, sin cambios de esquema o publicación.
