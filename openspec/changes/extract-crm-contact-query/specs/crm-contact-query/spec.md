## ADDED Requirements
### Requirement: Consulta compartida de contactos y leads
El CRM SHALL conservar los filtros y el orden del listado y exportación en la empresa activa.
#### Scenario: Relaciones múltiples
- **WHEN** coinciden varias relaciones locales vigentes del mismo usuario
- **THEN** aparece una fila sin ID individual, con cargo y departamento de la principal y desempate por mayor ID, restringiendo también la selección a clp para leads.
#### Scenario: Páginas y exportación
- **WHEN** se recorren las páginas con un orden inequívoco y se exporta el mismo filtro
- **THEN** coinciden los IDs en orden, sin relaciones eliminadas o de otra empresa y sin cambiar permisos.