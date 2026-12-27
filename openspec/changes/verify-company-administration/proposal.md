## Why
La fase 10.11 de refactor-laravel13-php84 cubre la administración de empresas, logotipos, planes, cuentas contratadas y módulos.
## What Changes
Verificar permisos, ámbito de empresa y persistencia de relaciones con pruebas HTTP sobre datos sintéticos.
## Capabilities
- company-administration
## Impact
Panel administrativo. Mantener la interfaz, el esquema y los contratos ajenos a la fase.
Restaurar la exportación de cuentas y filtrar las cuentas CRM por empresa activa al consultar sectores.
Unificar companies.store en el permiso companies.create. Corregir alta transaccional, ámbito de empresa, cancelación, validación de planes y consulta histórica.
