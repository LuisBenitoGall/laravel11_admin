## ADDED Requirements
### Requirement: Candidata sin los dos avisos moderados de 13.7
Los bloqueos SHALL resolver los dos avisos sin ampliar las restricciones ni modificar dependencias ajenas.
#### Scenario: Auditoría de la candidata
- **WHEN** se auditan los bloqueos con y sin desarrollo
- **THEN** no aparecen los dos avisos y se registran los riesgos restantes
#### Scenario: Regresión
- **WHEN** se reconstruye la candidata
- **THEN** se comprueban ambos motores, los activos, SSR y los controles funcionales de 13.7 en aislamiento
