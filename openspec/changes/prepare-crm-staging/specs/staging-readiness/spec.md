## ADDED Requirements
### Requirement: Preparación de la entrega
La revisión SHALL distinguir la aceptación local de la autorización para publicar.
#### Scenario: Candidata verificada
- **WHEN** termina la regresión local
- **THEN** se identifican versión, pruebas, dependencias, cachés, compilaciones y riesgos pendientes.
#### Scenario: Fallo durante el ensayo
- **WHEN** falla un criterio crítico
- **THEN** el procedimiento exige detener la promoción y comprobar la recuperación de la entrega anterior.
