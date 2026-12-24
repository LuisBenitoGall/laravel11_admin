## Why
Fase 9.3.3 de refactor-laravel13-php84. La empresa que actúa como proveedor de sus clientes también puede ser cliente de sus proveedores.

## What Changes
Comprobar altas, edición compartida, estado, bajas, exportación, duplicados e importación CRM. No completar las rutas antiguas sin implementación.

## Capabilities
### New Capabilities
- `commercial-relations-regression`: Clientes, proveedores y contactos.

### Modified Capabilities
Ninguna. Se conservan los contratos existentes.

## Impact
Respetar la dirección del vínculo, los modelos compartidos y la empresa activa incluso para Super Admin. Reproducir el formulario real de Inertia y probar en bases desechables.

Por decisión del responsable, exigir el permiso de actualización de cada lado además de companies.update y mantener los requisitos actuales de las dos vías de alta.
