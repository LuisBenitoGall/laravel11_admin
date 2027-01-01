## ADDED Requirements
### Requirement: Edición de usuarios en scope-user-edit-account
El CRM SHALL conservar el contexto de la empresa activa al editar usuarios.
#### Scenario: Cuenta predeterminada ajena
- **WHEN** el contacto local referencia una cuenta de otra empresa incluso para Super Admin
- **THEN** no se exponen la cuenta ni su identificador y se conserva la fila histórica.
#### Scenario: Relación de otra empresa
- **WHEN** from_account solo vincula al usuario mediante otra empresa
- **THEN** se ignora y se utiliza la cuenta predeterminada local válida o ninguna.
