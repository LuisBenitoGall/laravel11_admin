# 12.6 · Dictamen de la migración

**Producción bloqueada.** La candidata puede seguir en pruebas privadas aisladas. La regresión automatizada es favorable, pero la aceptación funcional, visual y operativa permanece abierta. No se autoriza fusionar, desplegar ni archivar.

Proyecto laravel11_admin, rama refactor_laravel13, revisión 9e0e13911589dcb93476d6cc8575c97f1a6e0c23. Este dictamen añade documentación. Véanse el [registro por etapa](etapas.md), los [50 commits con su padre y cambios OpenSpec](revisiones.tsv) y el [procedimiento de construcción y vuelta](reversion.md).

## Evidencia contrastada

| Ámbito | Resultado | Límite |
| --- | --- | --- |
| [12.1 Inventario](../define-crm-acceptance/informe.md) | 488 rutas. Se mantienen los 486 pares de método y URI originales. Se añadieron exportación de contenidos y actualización de productos. | [65 acciones incompletas y nueve índices 501](../define-crm-acceptance/limitaciones.tsv) siguen separados por decisión del responsable. |
| [12.2 Acceso](../verify-access-acceptance/informe.md) | El POST del selector recupera la protección estándar. Sin origen verificado y con token ausente o antiguo devuelve 419. Cambio autorizado y revocación verificados. | El GET que cambia de empresa y el selector inicial ausente son problemas distintos. |
| [12.3 Operación](../verify-operational-acceptance/informe.md) | 414 rutas operativas observadas. Coinciden los 1201 pares comunes de ruta y prueba entre SQLite y MySQL en códigos, excepciones de validación detectadas y recuentos de escritura. | No demuestra igualdad de todas las filas ni cubre cada combinación de pantalla, rol y empresa frente a Laravel 11. |
| [12.4 Resiliencia](../verify-integration-resilience/informe.md) | MySQL 459 aprobadas y 7085 aserciones. SQLite 458 aprobadas y 7065 aserciones. El caso omitido de notas históricas pasó en MySQL. | Proveedores simulados. La repetición de Brevo fue manual. No se midió recuperación de infraestructura. |
| [12.5 Presentación](../verify-visual-performance/informe.md) | 42 de 44 imágenes históricas idénticas. Las dos diferencias reproducen la baja propia protegida. Otras 48 combinaciones sin referencia. SSR e historial correctos en la muestra. | Desbordamientos, traducciones y tiempos pendientes. Las capturas estables no prueban acceso a todos los controles. |

En 12.6 se revisaron las pruebas anteriores sin repetir PHPUnit ni Chromium. Desde 85661d35 solo cambió OpenSpec. Coinciden por SHA-256 los 1116 archivos rastreados comparados con la copia aislada de aplicación, pruebas, recursos, configuración, manifiestos y bloqueos. Los 267 archivos únicos referenciados por el manifiesto cliente existen y se comprobó la entrada SSR. Git no rastrea vendor, public/build ni bootstrap/ssr. No hay diferencias en database/migrations ni database/schema desde 7ce421ed. Esto no acredita el esquema real ni garantiza que datos escritos por la candidata sean legibles por versiones anteriores.

## Decisiones necesarias por orden de prioridad

| Prioridad y responsable propuesto | Hallazgo | Evidencia para levantar la reserva |
| --- | --- | --- |
| 1 · Negocio y desarrollo | Brevo puede reincorporar a un miembro que retiró el consentimiento. El fallo parcial puede terminar sin reintento automático. El tiempo de reserva predeterminado de 90 s puede solaparse con trabajos de 300–3600 s. | Acordar tratamiento de bajas, probar retirada y repetición sin duplicados. Verificar límites efectivos y recuperación del trabajador. Mantener bloqueada la sincronización real mientras tanto. |
| 1 · Negocio y desarrollo | [Permisos y datos compartidos](../audit-phase-eleven/informe.md). Destinos libres en categorías, guardado compartido y conversión CRM, permisos heredados de miembros e imágenes, GET de cambio de empresa. | Definir el alcance por acción. Demostrar denegaciones sin escrituras ni exposición entre empresas. Registrar excepciones expresas sin relajar el aislamiento. |
| 1 · Responsable de entrega | [Editor y dependencias](../secure-crm-dependencies/informe.md). El control de incrustación está oculto. Queda una decisión explícita sobre el aviso histórico del editor. | Resolver o aceptar formalmente el riesgo residual, repetir auditorías y construir desde cero en entorno autorizado. Validar SheetJS y ensayar la vuelta. |
| 2 · Producto y QA | En cuentas CRM móviles hay acciones fuera de pantalla en ambos idiomas y claves inglesas sin traducir. Persisten 16 desbordamientos históricos. | Corregir y repetir controles táctiles, idiomas y navegación. Revisar [captura española](../verify-visual-performance/cuenta-es.png) e [inglesa](../verify-visual-performance/cuenta-en.png). |
| 2 · Desarrollo y operación | Diez pantallas más lentas en ambas rondas. La consulta adicional de empresa no explica toda la diferencia. Productos suma seis consultas por fila adicional en las dos versiones. | Mantener el control de empresa. Medir con volúmenes equivalentes y umbrales acordados. Separar el coste heredado de la regresión y cerrar desviaciones. |
| 2 · Producto y QA | Faltan la plantilla XLS original, reapertura de todas las exportaciones y comprobación exhaustiva de recorridos. El borrado de tipos contables apunta a un método ausente. | Obtener la plantilla y verificar resultados. Mantener las 74 limitaciones fuera del cómputo funcional. Revisar las acciones expuestas y su alcance antes de publicar. |

Prioridades propuestas para ordenar trabajo, sin modificar las decisiones de negocio vigentes. La [lista principal](../refactor-laravel13-php84/tasks.md) conserva abiertas 3.1, 3.3 y 3.5. La documentación de 12.6 puede cerrarse sin cerrar la migración. Tras las correcciones se requiere nueva revisión de la candidata exacta y autorización independiente.
