## ADDED Requirements

### Requirement: Empresa activa en todos los módulos
El CRM SHALL limitar los datos empresariales a la empresa activa para todos los roles, incluido Super Admin.

#### Scenario: Acceso fuera de contexto
- **WHEN** un usuario de A y B intenta acceder a un documento de B con A activa
- **THEN** se devuelve 403 o 404 sin exponer ni modificar el documento

#### Scenario: Cambio legítimo
- **WHEN** el usuario selecciona B y dispone de permisos en B
- **THEN** se permite el acceso conforme a su rol

#### Scenario: Sin empresa
- **WHEN** falta el contexto de empresa
- **THEN** no se autoriza el acceso a los datos empresariales

#### Scenario: Gestión de productos
- **WHEN** se consulta, edita, elimina o cambia de estado un producto desde el panel de otra empresa
- **THEN** se deniega la operación sin cambios, también para Super Admin, conservando el canal público del contexto B de modules/product

#### Scenario: Selección de una empresa por parámetro
- **WHEN** la petición de listado o exportación de contactos indica otra empresa
- **THEN** la consulta y la clave de caché usan la empresa activa de la sesión

#### Scenario: Recursos del panel
- **WHEN** se solicita un registro empresarial mediante una ruta interna o se cambia su estado por identificador
- **THEN** se exige que el registro pertenezca a la empresa activa antes de consultar o escribir y se conservan los permisos ordinarios

#### Scenario: Datos compartidos
- **WHEN** se opera con un catálogo global, una empresa vinculada o un usuario que pertenece a varias empresas
- **THEN** el límite de propiedad recae sobre los registros empresariales y no sobre los maestros compartidos
