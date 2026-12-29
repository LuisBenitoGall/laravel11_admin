## ADDED Requirements

### Requirement: Aceptación visual y coste
La revisión SHALL identificar cambios de imagen, comportamiento y consultas frente a la referencia sintética.

#### Scenario: Pantallas comparables
- **WHEN** se repiten once pantallas en dos tamaños y dos idiomas
- **THEN** se registran diferencias, estabilidad, desbordamientos y errores

#### Scenario: Recorridos modificados
- **WHEN** se reproducen fichas y avisos sin referencia
- **THEN** se separa su evidencia de la comparación histórica

#### Scenario: Rendimiento
- **WHEN** se mide el kernel con datos equivalentes
- **THEN** se contrastan consultas y tiempos sin incluir SSR y se investigan aumentos repetibles
