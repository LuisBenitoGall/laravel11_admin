## Why
La auditoría 14.1 detectó trazas de formularios y datos de peticiones en la consola del panel. En 62e090e7 quedan 44 llamadas log, 62 error y 6 warn en las fuentes auditadas.
## What Changes
En 14.1.H de refactor-laravel13-php84 retirar las trazas de desarrollo y limitar los avisos y errores a diagnósticos de operación sin datos introducidos ni objetos de respuesta.
## Impact
Fuentes React y utilidades de resources/js. Mantener interfaz, acciones, navegación y validaciones. No editar el paquete heredado app.js ni la instantánea ziggy.js, excluidos de la auditoría.
