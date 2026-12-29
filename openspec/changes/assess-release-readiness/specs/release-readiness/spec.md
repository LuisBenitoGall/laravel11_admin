## ADDED Requirements

### Requirement: Dictamen trazable
La evaluación SHALL identificar la revisión, evidencias, diferencias y riesgos que condicionan la entrega.

#### Scenario: Evidencia incompleta
- **WHEN** persisten regresiones sin cerrar o falta autorización
- **THEN** se identifica el requisito pendiente y se mantiene bloqueada la promoción

#### Scenario: Reversión
- **WHEN** se revisa el retorno de una etapa
- **THEN** se distingue el punto recuperable, su prueba y los límites de recuperación de datos
