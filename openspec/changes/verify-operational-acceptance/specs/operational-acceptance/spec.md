## ADDED Requirements

### Requirement: Contraste operativo por área
La aceptación SHALL identificar diferencias de respuesta y datos por escenario y preservar el inventario de limitaciones.

#### Scenario: Ejecución aislada
- **WHEN** se ejecuta la matriz en SQLite y MySQL
- **THEN** se registran resultados por área y discrepancias respecto a la base previa

#### Scenario: Acción incompleta
- **WHEN** una acción apunta a una de las 74 limitaciones
- **THEN** se registra aparte sin atribuirle éxito funcional
