## Context
Los usuarios son globales. Los contactos, cuentas, listas y oportunidades pertenecen a la empresa activa. La vista rápida prevista por el panel usaba una plantilla de cuentas y carecía de método.

## Goals / Non-Goals
Conservar las columnas y los permisos existentes salvo la autorización expresa de vista rápida. No añadir campos ni alterar las importaciones.

## Decisions
Exigir crm-opportunities.index para la vista rápida y mostrar acciones de edición según permiso. Admitir usuarios existentes del maestro global y restringir la cuenta opcional a la empresa activa. Mantener el contacto de la oportunidad durante la edición. Conservar leads solo en la pantalla, sin exigirlo en su exportación. Usar un origen controlado en el retorno tras crear listas.

## Risks / Trade-offs
La exportación de leads conserva una diferencia de autorización. Tipo, inicio y fin no tienen campos propios en la tabla. No se inventan valores.

## Migration Plan
Revertir al código db23bcb9 si procede y regenerar cliente, SSR y caché de rutas. Sin migraciones.
