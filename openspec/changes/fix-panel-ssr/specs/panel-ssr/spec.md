## ADDED Requirements
### Requirement: Renderizado del panel
El panel SHALL entregar HTML útil desde Node y conservar la interacción tras hidratarse.
#### Scenario: Panel autenticado
- **WHEN** se envían propiedades sintéticas del panel a /render
- **THEN** el cuerpo JSON contiene el panel y React reutiliza el nodo inicial sin errores.
#### Scenario: Navegación en cliente
- **WHEN** se interactúa con el menú y el historial de Inertia
- **THEN** Bootstrap funciona y el historial conserva la navegación sin recarga.
