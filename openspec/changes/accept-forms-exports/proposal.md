## Why
La fase 13.6.4 de stabilize-crm-release y refactor-laravel13-php84 amplía los recorridos de formularios y exportaciones tras 13.6.1.
## What Changes
Verificar formularios en navegador y contrastar rutas y descargas de TableExporter. Formalizar XLSX y PDF por decisión del responsable.
## Impact
Pruebas privadas y contrato de core/patterns/data_tables_spec. En el archivo del cambio sustituir CSV por XLSX para TableExporter en las secciones de requisitos comunes y exportación. No alterar otros formatos ni activar rutas incompletas.
