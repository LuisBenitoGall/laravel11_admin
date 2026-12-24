## ADDED Requirements

### Requirement: Autenticación y permisos de administración
El CRM SHALL conservar los contratos funcionales y visuales de refactor-laravel13-php84 al actualizar la plataforma.

#### Scenario: Autenticación
- **WHEN** la verificación falla o se supera el límite
- **THEN** el usuario sigue sin sesión.

#### Scenario: Privilegios
- **WHEN** un administrador carece del permiso requerido
- **THEN** la operación se deniega y no se modifican datos.

#### Scenario: Permiso concedido
- **WHEN** un administrador autorizado gestiona permisos de su empresa
- **THEN** los cambios solicitados se guardan y pueden revertirse.

#### Scenario: Roles de empresa
- **WHEN** se intenta administrar un rol propio de otra empresa incluso con Super Admin
- **THEN** se exige cambiar antes de empresa activa y se preservan los roles globales y universales.

#### Scenario: Exportación aislada
- **WHEN** coinciden los filtros aplicados por usuarios, empresas o rutas distintas
- **THEN** cada respuesta refleja solo su conjunto autorizado de roles o permisos.

#### Scenario: Segundo factor y módulo
- **WHEN** una empresa vinculada exige segundo factor o falta el módulo de configuración para un administrador ordinario
- **THEN** solo un código vigente permite el acceso y la ausencia del módulo impide cambios de permisos.

#### Scenario: Límite aprobado de credenciales
- **WHEN** se acumulan cinco fallos de credenciales para un correo e IP en la ventana de un minuto
- **THEN** esa combinación permanece bloqueada hasta vencer la ventana, las demás conservan su acceso y una validación correcta limpia el contador sin omitir el segundo factor.
