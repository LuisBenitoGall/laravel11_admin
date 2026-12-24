## Why
La fase 4.1 de refactor-laravel13-php84 detectó en crm-regression-baseline que Super Admin podía operar sobre documentos de B con A activa. El responsable confirma el aislamiento para todos los módulos.

## What Changes
Definir la regla transversal y corregir primero el caso reproducido en documentos. Verificar los demás módulos por separado. Documentar marketing.index sin alterar la ruta ni crear el controlador.

## Capabilities
### New Capabilities
- `active-company-boundary`: acceso a datos empresariales sujeto a la empresa activa para todos los roles.
### Modified Capabilities
Ninguna. La galería ya exige aislamiento.

## Impact
Autorización de documentos, pruebas con datos sintéticos y validación MySQL local independiente. Sin cambios de interfaz ni esquema del CRM.
