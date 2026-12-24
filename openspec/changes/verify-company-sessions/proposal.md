## Why
El bloque 9.3.2 de refactor-laravel13-php84 debe validar que la empresa activa siga habilitada y vinculada.

## What Changes
Validar la vigencia de la empresa en las selecciones GET y POST y en cada petición administrativa. Cerrar la sesión con aviso cuando deje de ser válida la empresa activa, según decisión del responsable. Recargar módulos y configuración al refrescar y excluir vínculos eliminados de listados y exportaciones.

## Capabilities
### New Capabilities
- `company-session-regression`: Sesión y separación entre empresas.

### Modified Capabilities
Se conserva la selección inicial y se refuerza el aislamiento definido en enforce-active-company.

## Impact
Usar User::companies como criterio de vigencia y los mecanismos de contexto existentes. No completar el selector pendiente ni alterar las operaciones globales de catálogo.
