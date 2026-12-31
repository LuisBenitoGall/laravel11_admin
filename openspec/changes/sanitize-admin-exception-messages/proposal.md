## Why
La auditoría 14.1 detectó mensajes técnicos en respuestas del panel. La fase 14.1.G de refactor-laravel13-php84 separa el diagnóstico de los mensajes visibles.
## What Changes
Sustituir detalles de excepciones por traducciones ES/EN en el selector de tipos contables y la lectura de archivos de contactos CRM. Registrar el origen técnico sin los datos de la petición.
## Impact
Mantener códigos, claves, redirecciones, validaciones funcionales, permisos y aislamiento. Sin migraciones ni servicios externos.

## Alcance confirmado
Cubrir excepciones por fila sin alterar causas conocidas, ocultar brevo_sync_error en la serialización del modelo y sanear el aviso obsoleto sin activar su ruta.
