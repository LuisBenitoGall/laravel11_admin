## ADDED Requirements
### Requirement: Fecha de alta de la persona
El filtro avanzado created_between SHALL usar users.created_at en los listados y exportaciones de contactos y leads.
#### Scenario: Fechas distintas
- **WHEN** la fecha de alta del usuario y la del vínculo difieren
- **THEN** el resultado incluye solo a las personas cuya fecha de usuario cumple el intervalo y coincide entre listado y exportación
#### Scenario: Límites parciales
- **WHEN** se envía solo el inicio o solo el fin
- **THEN** se aplica el límite inclusivo desde medianoche o hasta las 23:59:59 del día indicado
