## Why
La fase 14.1.I.2 de refactor-laravel13-php84 aborda las reglas, opciones y presentación de filtros avanzados que siguen en CrmContactController tras simplify-crm-contact-legend.
## What Changes
Caracterizar y extraer las doce definiciones y nueve controles a un servicio sin estado. Mantener el contrato de table.adhocFilters para contactos, leads y constructor de listas.
## Impact
No cambiar consulta base, orden, permisos, leyenda, interfaz, importaciones ni esquema. Mantener la empresa del contexto como única fuente de opciones y condiciones locales.
