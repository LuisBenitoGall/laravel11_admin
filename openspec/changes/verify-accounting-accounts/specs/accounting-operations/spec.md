## ADDED Requirements
### Requirement: Plan por empresa
El sistema SHALL limitar el plan contable a la empresa activa incluso para Super Admin.
#### Scenario: Selección de padre
- **WHEN** se buscan agrupadoras o se propone una cuenta padre
- **THEN** solo se ofrecen grupos activos locales y se rechazan padres ajenos o no agrupadores.
#### Scenario: Gestión
- **WHEN** se consulta una cuenta, cambia su estado o se elimina
- **THEN** se exigen los permisos de la ruta y se conserva la cuenta de otra empresa.
#### Scenario: Generación
- **WHEN** se generan las cuentas de IVA dos veces
- **THEN** hay un uso local por lado y tipo activo sin alterar los usos ajenos.
#### Scenario: Usos vinculados
- **WHEN** se vincula una cuenta CRM de cliente o proveedor o se consulta la ficha de IVA
- **THEN** se rechazan cuentas CRM ajenas y se excluyen vínculos a cuentas contables ajenas.
#### Scenario: Alta manual
- **WHEN** se envía un código manual
- **THEN** se admite si solo existe en otra empresa y se rechaza su repetición local.
#### Scenario: Actualización
- **WHEN** se guarda el nombre con estado opcional
- **THEN** solo cambian nombre, estado explícito y auditoría, conservando el estado omitido.
