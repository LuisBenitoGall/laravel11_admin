## ADDED Requirements
### Requirement: Regresión de rama trazable
La verificación SHALL identificar la revisión, el aislamiento, las pruebas ejecutadas y sus límites.
#### Scenario: Reconstrucción
- **WHEN** se reconstruye la candidata
- **THEN** se verifican dependencias, recursos, rutas y cachés sin alterar los bloqueos.
#### Scenario: Ejecución
- **WHEN** se ejecutan las suites
- **THEN** se informan éxitos, fallos y omisiones por motor y los recorridos del navegador.
#### Scenario: Deuda
- **WHEN** se revisa el resultado frente a 14.1
- **THEN** se clasifican los doce hallazgos y se registran aparte las limitaciones funcionales y los riesgos pendientes.
