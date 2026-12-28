## Context
Seis clases de validación ausentes afectan a siete rutas. OrderFilterRequest bloquea dos más. Los controladores y sus dependencias están incompletos.

## Decisions
Añadir un middleware terminal después de los controles existentes y antes de resolver argumentos del controlador. Mantener cada acción y nombre de ruta para retirar el middleware individualmente cuando el listado sea funcional. Responder JSON breve o una página Inertia con el diseño administrativo y traducciones existentes del proyecto ampliadas con el aviso. Evitar caché de la respuesta 501.

## Risks
Un 501 indica una función pendiente. No demuestra recuperación de la consulta. La redirección por ausencia de módulo en efectos y facturas se mantiene antes del permiso. Comprobar navegación Inertia y acceso HTTP directo.
