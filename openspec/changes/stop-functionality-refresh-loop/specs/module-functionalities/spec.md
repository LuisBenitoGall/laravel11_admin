## ADDED Requirements
### Requirement: Carga estable de funcionalidades
La pestaña SHALL respetar el módulo seleccionado y evitar lecturas repetidas.
#### Scenario: Reposo
- **WHEN** se abre la pestaña y se espera sin interacción
- **THEN** se consulta una vez el módulo seleccionado y no se repite en reposo.
#### Scenario: Alta y exportación
- **WHEN** se confirma un alta o se pide Excel o PDF
- **THEN** cada operación provoca una consulta y el resultado vacío mantiene su aviso sin descarga.
