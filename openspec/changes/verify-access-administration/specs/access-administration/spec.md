## ADDED Requirements
### Requirement: Roles y configuración
El CRM SHALL aislar los roles locales y conservar los permisos aplicables al catálogo.
#### Scenario: Roles locales
- **WHEN** se consulta o modifica un rol de otra empresa incluso como Super Admin
- **THEN** se deniega el acceso y se conservan permisos y rol.
#### Scenario: Asignación
- **WHEN** se añaden o quitan permisos de un rol local autorizado
- **THEN** las operaciones individuales y múltiples conservan los permisos ajenos a la petición.
#### Scenario: Catálogos
- **WHEN** se administran módulos, funcionalidades y permisos
- **THEN** se comprueban los permisos, los vínculos y los archivos generados, sin cambios ante denegación.
#### Scenario: Roles globales
- **WHEN** se crea o gestiona un rol universal o se gestiona Super Admin
- **THEN** solo Super Admin puede hacerlo y los demás usuarios reciben el formulario local sin la opción universal.
#### Scenario: Nombres
- **WHEN** se repite el nombre de un rol dentro de su ámbito
- **THEN** se valida el nombre almacenado con su prefijo local o sin él para universales.
#### Scenario: Integridad del catálogo
- **WHEN** se repite el slug de módulo o falta el destino al crear funcionalidad o permiso
- **THEN** se devuelve un error de validación sin escrituras. Al renombrar un módulo se conserva el permiso anterior.
