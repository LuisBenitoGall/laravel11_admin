## Why
Fase 9.3.4 de refactor-laravel13-php84. La gestión del catálogo se separa de la consulta externa conforme a modules/product.

## What Changes
Verificar productos, patrones, categorías y configuración empresarial con permisos, módulos y exportaciones aisladas.

## Capabilities
### New Capabilities
- `product-catalog-regression`: Productos, patrones y configuración.

### Modified Capabilities
Ninguna. Se conservan los contratos existentes.

## Impact
Probar primero en copia aislada. Conservar los componentes, las rutas públicas existentes y los contratos ajenos a esta fase.

El responsable autoriza conectar PUT products.update, exigir products.index dentro de la empresa para la vista rápida y documentar sin cambios la política de lectura externa.
