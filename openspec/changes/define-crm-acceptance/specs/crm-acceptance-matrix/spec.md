## ADDED Requirements

### Requirement: Inventario de aceptación reproducible
La fase 12 SHALL mantener separados los resultados observados, los criterios de aceptación y los riesgos pendientes.

#### Scenario: Ruta observada
- **WHEN** la suite aislada ejecuta una ruta
- **THEN** su método, plantilla URI, escenario de prueba y estado se vinculan sin guardar secretos ni cargas

#### Scenario: Ruta incompleta
- **WHEN** falta implementación o la respuesta autorizada es 501
- **THEN** se identifica el impedimento sin declarar aceptado el flujo

#### Scenario: Integraciones y flujos
- **WHEN** se revisa un módulo o proveedor
- **THEN** se especifican escenarios, evidencia, resultado esperado, aislamiento y comprobaciones pendientes antes de la aceptación
