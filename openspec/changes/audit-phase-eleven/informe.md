# 11.10 · Auditoría de cierre de la fase 11

**Dictamen.** La revisión e39c128b supera la regresión automatizada. Se puede cerrar la fase 11 y continuar la aceptación en un entorno aislado. No recomiendo promoverla a producción. Hay 74 rutas con limitaciones estructurales identificadas y riesgos de consentimiento y autorización pendientes de decisión. No se archiva la migración principal.

## Alcance y resultados

[Fases y revisiones](fases.tsv). Los nueve cambios desde adef0588 suman 35 tareas marcadas y ninguna pendiente en sus listas. Esta auditoría solo incorpora documentación. Se verificaron 1012 archivos coincidentes en la copia de laravel11_admin, entre ellos aplicación, rutas, pruebas, configuraciones, migraciones, recursos, traducciones y manifiestos seleccionados. PHP 8.4.27, Laravel 13.49.0, PHPUnit 12.5.37 y Vite 6.4.6.

| Comprobación | Cierre 10 | Cierre 11 |
| --- | ---: | ---: |
| MySQL 8.4 desechable | 416 correctas | 453 correctas, 7014 aserciones |
| SQLite en memoria | 415 correctas y 1 omitida | 452 correctas y 1 omitida, 6994 aserciones |
| Solicitudes observadas en SQLite | 1676 | 1838 |
| Rutas con solicitudes | 422 de 488 | 423 de 488 |
| Rutas con algún 2xx | 260 | 266 |
| Clase o método pendiente | 66 | 65 |

ContactDataTest omite en SQLite el caso de notas históricas sin empresa por la nulabilidad del esquema. El caso pasó en MySQL. Se verificaron el directorio, el proceso y el cierre de la instancia desechable. Compilación aislada de cliente y SSR correcta, 3128 y 274 módulos. Persisten avisos de API e importaciones obsoletas de Sass y paquetes de más de 500 kB. Los 33 archivos PHP modificados desde el cierre de fase 10 superan la comprobación de sintaxis.

## Interpretación del inventario

[Rutas y resultado anterior](rutas.tsv) · [Recuentos HTTP](respuestas.tsv) · [Diferencias de middleware y resolución](cambios.tsv)

No cambian métodos, URI, nombres ni acciones. Las once diferencias son el permiso de company-modules.toggle, la recuperación y el permiso de marketing-campaigns.show, y los nueve listados con respuesta controlada. Los estados y recuentos por ruta coinciden con 11.9. No hay rutas observadas exclusivamente con 401.

| Clasificación de 11.10 | Rutas | Lectura |
| --- | ---: | --- |
| Algún 2xx | 266 | Incluye avisos y archivos simulados. Un 2xx aislado no garantiza un flujo funcional. |
| 3xx sin 2xx ni 501 | 148 | Incluye redirecciones de éxito, validación o acceso. |
| 501 controlado | 9 | Sin listado funcional. Se prioriza 501 sobre 302 por falta de módulo en efectos y facturas. |
| Sin solicitud | 65 | Coinciden con las excepciones revisadas por AdminRouteCoverageTest. |

El [cierre anterior](../audit-phase-ten/informe.md) priorizaba 3xx sobre 5xx. El nuevo criterio evita clasificar como funcionales los dos avisos contables. Los 500 registrados en once rutas con otros resultados corresponden a escenarios de fallo probados en contenidos, formularios externos, alta de empresas y baja de usuarios. No hubo fallos de PHPUnit. No se deduce de ello que se hayan descartado todos los errores reales.

Las seis incorporaciones al grupo 2xx son edición y traslado de categorías, edición de producto, estado del patrón, edición de movimiento y vista rápida de campañas. La verificación de correo queda acreditada por el 302, el evento y el registro en base de datos. [Evidencia de 11.9](../verify-positive-routes/informe.md).

## Riesgos y orden de decisión

1. **Datos y consentimiento.** [11.1](../protect-shared-users/informe.md) protege bajas compartidas y separa contactos de usuarios. [11.5](../protect-brevo-sync/informe.md) detiene las escrituras si falla la lectura remota. Sigue siendo posible exportar a una persona que retiró el consentimiento tras el alta. Antes de usar Brevo con datos reales, definir la exclusión y el tratamiento de miembros remotos, probar retiradas y reintentos simulados. Se conservan el maestro global y los permisos heredados de contactos, imágenes y miembros.
2. **Autorización.** [11.2](../protect-crm-account-ownership/informe.md) protege PUT y DELETE propios. companies.update puede sincronizar datos sin titularidad CRM y la conversión conserva la diferencia entre interfaz y servidor. [11.3](../protect-category-targets/informe.md) confirma que se admiten destinos inexistentes y tipos libres. [11.4](../protect-company-module-toggle/informe.md) exige el permiso del listado, pero permite modificar módulos ocultos por nivel o estado. Son decisiones conservadas, no riesgos resueltos.
3. **Disponibilidad.** Los [nueve índices](../handle-unimplemented-indexes/informe.md) requieren implementación o exclusión expresa del alcance. Las otras 65 rutas pendientes son 60 GET/HEAD, dos PUT y tres DELETE. Falta la clase de marketing.index y hay 64 métodos ausentes o no públicos. Priorizar el selector de varias empresas y la baja de tipos contables por tener llamadas visibles. [11.8](../restore-campaign-preview/informe.md) detalla las otras cuatro escrituras sin habilitar. Sigue ausente storage/app/templates/contactos-import.xls. La descarga sintética no acredita el documento original.
4. **Diferencias de negocio.** [11.6](../fix-stock-movement-signs/informe.md) recupera los tres signos representables. Devolución interna sigue deshabilitada. El catálogo no prueba movimientos físicos. Persisten las limitaciones de operaciones masivas de categorías, permisos tras renombrar módulos y concurrencia de publicaciones y cachés descritas en 10.16.
5. **Aceptación y operación.** Mantener las ocho tareas abiertas del [cambio principal](../refactor-laravel13-php84/tasks.md). Completar inventario y comparación visual autenticada, rendimiento y consultas, CSRF, trabajos y reintentos, dependencias del editor y aprovisionamiento de SheetJS, compilación limpia y ensayo de reversión. [Controles de preproducción](../prepare-crm-staging/informe.md). Esta fase no repitió navegador, concurrencia, instalación desde cero, integraciones reales ni despliegue.

## Reproducción

En una copia desechable de e39c128b sin archivos de entorno ni configuración cacheada, verificar testing, URL local, caché y sesión en memoria, correo simulado y red externa bloqueada. Ejecutar php vendor/bin/phpunit --do-not-cache-result en cada motor por separado. Usar SQLite en memoria y MySQL exclusivo con datos sintéticos. Compilar Vite y Vite --ssr en destinos nuevos.

En SQLite registrar mediante RequestHandled solo métodos declarados, plantilla URI y estado. Cruzar esos campos con el router por métodos y URI. Verificar clase y método público por reflexión. Contrastar con la lista de excepciones, agrupar estados por ruta y conservar solo datos agregados. Prioridad de clasificación en esta revisión: 2xx, 501, 3xx, otros errores y sin registro. Los códigos de éxito se interpretan junto a las aserciones de negocio.
