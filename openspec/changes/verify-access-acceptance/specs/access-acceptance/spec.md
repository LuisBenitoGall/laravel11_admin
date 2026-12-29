## ADDED Requirements

### Requirement: Acceso y aislamiento verificables
La aceptación SHALL contrastar el acceso real en entorno local y las pruebas de permisos con empresas sintéticas.

#### Scenario: Acceso y CSRF
- **WHEN** se envían peticiones de sesión válidas e inválidas
- **THEN** se documentan la verificación de origen y token y el estado de sesión resultante

#### Scenario: Empresa activa
- **WHEN** cambia la empresa o se revoca el vínculo
- **THEN** se comprueban denegación de accesos ajenos y cierre sin selección automática

#### Scenario: Perfil y permisos
- **WHEN** se ejercitan permisos ordinarios, Super Admin, segundo factor y bloqueo temporal
- **THEN** se comprueban resultados positivos y negativos sin comunicaciones reales
