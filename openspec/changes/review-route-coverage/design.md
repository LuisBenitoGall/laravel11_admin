## Context
Los nombres de las rutas y la caché no garantizan la existencia de las acciones.
## Goals / Non-Goals
Detectar nuevas ausencias y cubrir accesos administrativos y edición de centros de coste. No activar ni retirar funciones.
## Decisions
Comparar por nombre y destino contra las excepciones revisadas. Separar peticiones de invitados de operaciones autenticadas. Conservar core/layout y cost-center-edit.
## Risks / Trade-offs
Las referencias literales no identifican todos los menús dinámicos. No equiparar denegación con éxito funcional.
## Migration Plan
Usar copia de pruebas aislada, sin tocar producción. Las pruebas y el inventario se pueden revertir juntos.
