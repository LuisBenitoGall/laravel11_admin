## Context
verify-company-administration documenta que la pantalla solo ofrece módulos activos de nivel 3. El controlador aplica el cambio a currentCompany y recalcula companyModules.

## Decisions
Reutilizar el middleware Spatie de la pantalla antes de entrar al controlador. No introducir permisos, filtros de módulo ni cambios de rol. Verificar ambas direcciones con y sin permiso y con identificador de empresa ajena en el cuerpo.

## Risks
company-modules.index autoriza también cambios. Un POST autorizado sigue pudiendo alterar módulos que el listado no muestra. La sesión puede incluirlos. Esta diferencia se conserva expresamente.
