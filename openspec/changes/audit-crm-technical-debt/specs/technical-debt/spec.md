## ADDED Requirements
### Requirement: Inventario verificable de deuda técnica
La revisión SHALL permitir priorizar hallazgos sin cambiar la aplicación ni revelar datos privados.
#### Scenario: Análisis reproducible
- **WHEN** se analiza el código versionado en local
- **THEN** se identifica la revisión y se conservan métricas, referencias, exclusiones y resultados del análisis sin datos de ejecución
#### Scenario: Priorización
- **WHEN** un indicador tiene impacto potencial sobre una función
- **THEN** se contrasta con su contexto y se distingue de reglas aprobadas antes de recomendar una intervención
