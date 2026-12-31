## Why
La auditoría 14.1 de refactor-laravel13-php84 detectó descargas con cabeceras ante errores de consulta. La fase 14.1.D distingue el error de una consulta válida sin filas.
## What Changes
Mantener XLSX y PDF según accept-forms-exports. Sustituir las descargas vacías observadas en 13.6.4 por avisos traducidos. Declarar claves de colección heredadas.
## Impact
TableExporter, consultas de exportación de useTableManagement, configuración de listados y mensajes ES/EN. Sin cambios de servidor, rutas, filtros, permisos, dependencias o aspecto.
