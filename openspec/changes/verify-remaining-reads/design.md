## Context
El inventario anterior solo registraba 401 para estas rutas. Algunas acciones tienen método pero faltan clases de solicitud o autorización efectiva.
## Decisions
Usar dos empresas sintéticas, usuarios ordinarios y Super Admin. Verificar los resultados observables y los defectos concretos sin aceptar errores genéricos como éxito. Usar almacenamiento simulado y bloquear comunicaciones.
## Risks
Las páginas Inertia y las descargas necesitan pruebas de contrato. El estado HTTP no garantiza que React pueda renderizar la página. No activar módulos incompletos.
La política debe consultar company_modules.module_id y modules.slug con estado activo y sin bajas lógicas. Se respeta la distinción con la vista rápida products.index. MAX devuelve texto y debe convertirse a fecha antes del uso HTTP.
Una prueba con reloj detenido reprodujo un 304 obsoleto. La versión de caché incorpora la cantidad de imágenes y el último identificador junto a la fecha en una sola consulta.
