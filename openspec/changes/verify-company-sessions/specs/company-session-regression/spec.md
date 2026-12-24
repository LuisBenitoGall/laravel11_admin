## ADDED Requirements

### Requirement: Sesión y separación entre empresas
El CRM SHALL conservar los contratos funcionales y visuales de refactor-laravel13-php84 al actualizar la plataforma.

#### Scenario: Selección válida
- **WHEN** se elige una empresa activa vinculada
- **THEN** la sesión y el contexto pasan a esa empresa con sus módulos y configuración.

#### Scenario: Selección inválida
- **WHEN** se solicita una empresa ajena, inactiva o desvinculada
- **THEN** se mantiene la selección válida anterior incluso para Super Admin.

#### Scenario: Vigencia
- **WHEN** se revoca la vinculación activa
- **THEN** el acceso se interrumpe antes de usar los datos de la empresa anterior.

#### Scenario: Exportación
- **WHEN** se solicitan empresas con filtros idénticos
- **THEN** cada usuario obtiene sus empresas vigentes sin reutilizar las de otro usuario.

#### Scenario: Cierre autorizado
- **WHEN** la empresa activa se desactiva o se revoca su vínculo durante la sesión, incluso al refrescarla
- **THEN** se cierra la sesión, se limpia el contexto y se redirige al acceso con aviso sin activar otra empresa.
