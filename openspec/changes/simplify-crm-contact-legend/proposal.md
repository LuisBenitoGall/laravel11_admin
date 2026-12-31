## Why
La fase 14.1.I de refactor-laravel13-php84 aborda responsabilidades mezcladas en controladores y componentes. La leyenda de filtros de CrmContactController ocupa 195 líneas y mezcla presentación, búsquedas y reglas históricas.
## What Changes
14.1.I.1 inventaría los bloques prioritarios y caracteriza la leyenda antes de extraerla a un servicio de lectura. Mantener el contrato de table.activeFiltersLegend para contactos y leads.
## Impact
Limitar el cambio al armado de la leyenda, la conexión del listado y sus pruebas. Sin modificar el filtrado real, exportaciones, importación, permisos, modelos, rutas, cliente ni datos.
