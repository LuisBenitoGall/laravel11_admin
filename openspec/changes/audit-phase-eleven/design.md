## Context
Los registros HTTP de la suite no demuestran por sí solos que un flujo funcione. Un 501 controlado sigue siendo un listado pendiente.

## Decisions
Comparar la revisión e39c128b con el cierre anterior y con 11.9. Verificar los archivos usados en la copia, aislar motores y red, agrupar respuestas por método y plantilla URI y separar funcionalidad, errores controlados y excepciones. Mantener sin marcar las tareas de migración que exceden esta evidencia.

## Risks
Las pruebas sintéticas no sustituyen las referencias visuales ni acreditan la operación real de terceros o el despliegue. Mantener visibles las decisiones de negocio pendientes.
