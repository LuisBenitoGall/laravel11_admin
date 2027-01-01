## ADDED Requirements
### Requirement: Importación por filas
El CRM SHALL conservar los contratos de crm-contacts-import, crm-contacts-import-row-identity y crm-contacts-import-account-resolution.
#### Scenario: Libro inválido
- **WHEN** la hoja activa no contiene datos o supera mil filas de datos
- **THEN** vuelve con el error de archivo sin escrituras.
#### Scenario: Identidad y cuenta
- **WHEN** la fila tiene nombre, correo personal o teléfono personal válido
- **THEN** se busca usuario por correo y después NIF y cuenta local por NIF y después nombre normalizado, sin reemplazar la cuenta del contacto existente.
#### Scenario: Fallo al guardar
- **WHEN** una fila falla al crear el contacto
- **THEN** se revierten los cambios de esa fila, se conserva su número y datos de corrección con motivo saneado y se sigue con la siguiente.