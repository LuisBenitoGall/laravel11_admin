## ADDED Requirements
### Requirement: Integridad de los identificadores manuales
El catálogo SHALL validar los identificadores antes de escribir en altas y ediciones.
#### Scenario: Normalización
- **WHEN** se envían letras ASCII y números con espacios, guiones o minúsculas
- **THEN** se eliminan los separadores, se usan mayúsculas y se acepta LEI de 20 y SWIFT de 11 o de 8 completado con XXX
#### Scenario: Edición parcial
- **WHEN** se omite un identificador o se envía vacío o null
- **THEN** se conserva el omitido y se borra el enviado vacío o null
#### Scenario: Valor inválido o reservado
- **WHEN** el formato es incorrecto o el valor normalizado pertenece a otro banco incluso eliminado
- **THEN** se devuelve error del campo sin escrituras y se permite conservar el valor propio
