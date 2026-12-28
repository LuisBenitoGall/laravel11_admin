## ADDED Requirements

### Requirement: Evidencia de cierre de fase 11
La auditoría SHALL vincular revisiones, pruebas y diferencias con el cierre anterior sin promover la rama.

#### Scenario: Regresión aislada
- **WHEN** se ejecutan las suites en SQLite y MySQL y la compilación
- **THEN** se documentan resultados, omisiones, diferencias y cierre de la instancia

#### Scenario: Revisión funcional
- **WHEN** se comparan las rutas y las respuestas observadas
- **THEN** se distinguen los recorridos positivos, las limitaciones deliberadas y los riesgos pendientes de producción
