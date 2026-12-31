## ADDED Requirements
### Requirement: Inventario de limitaciones de navegación
La revisión SHALL distinguir el contrato JSON de la navegación a páginas Inertia y conservar las decisiones anteriores.
#### Scenario: Vista rápida y acceso directo
- **WHEN** se revisan las cinco rutas show con acceso autorizado
- **THEN** se identifica la respuesta por tipo de petición y la disponibilidad del componente sin implementar ninguna página
#### Scenario: Ramas heredadas
- **WHEN** se identifica una referencia en un listado protegido por 501 o una acción sin ruta
- **THEN** se refleja su alcance real sin ampliar el inventario por duplicación
