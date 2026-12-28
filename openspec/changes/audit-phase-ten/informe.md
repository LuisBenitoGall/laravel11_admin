# 10.16 · Auditoría de cierre de la fase 10

**Dictamen.** La revisión de cobertura termina en la revisión 8f9a60b8 de laravel11_admin, rama refactor_laravel13. No recomiendo promover esta revisión a producción sin resolver o delimitar los riesgos de datos y las funciones afectadas. La migración principal sigue abierta. Esta auditoría solo añade documentación.

## Evidencia

[Historial de 10.1 a 10.15](fases.tsv). Los 16 informes incluyen la corrección bancaria independiente de 10.2. Sus listas suman 60 tareas completadas y ninguna pendiente. La revisión de cada fila corresponde al último cambio del informe, no necesariamente al del código. El aislamiento de centros de coste de 10.1 está cubierto. Las limitaciones expresamente conservadas siguen vigentes.

| Comprobación | Resultado |
| --- | --- |
| PHP 8.4.27, Laravel 13.49.0, SQLite en memoria | 415 superadas, una omitida, 5993 aserciones |
| MySQL 8.4 desechable | 416 superadas, 6013 aserciones, cierre verificado |
| Comparación con la copia de prueba | 640 archivos coincidentes en app, routes, tests, config, migraciones, bootstrap y manifiestos seleccionados |
| Inventario frente a 10.13 | Sin cambios en métodos, URI, nombres, acciones, middleware ni resolución |
| Grupo de 35 rutas de 10.15 | Mismos estados observados en todas |

ContactDataTest omite en SQLite las notas históricas sin empresa porque la migración solo admite ese valor nulo en MySQL. La prueba pasó en MySQL. No se repitieron navegador, compilación, sincronizaciones reales, ensayos de concurrencia ni despliegue.

## Inventario completo

[Rutas](rutas.tsv) y [recuentos por respuesta](respuestas.tsv). Las 1676 solicitudes registradas corresponden a 422 de 488 rutas (86,5 %). No quedan rutas observadas exclusivamente con 401. Esa mejora no elimina los huecos funcionales.

| Resultado observado | Rutas | Interpretación |
| --- | ---: | --- |
| Algún 2xx | 260 | Incluye pruebas con archivos simulados y páginas de aviso |
| Algún 3xx sin 2xx | 147 | Hay redirecciones de éxito, validación y denegación. Revisar los efectos en cada prueba |
| Solo errores, incluido 500 | 7 | Clases de solicitud ausentes |
| Solo 4xx | 8 | Dos denegaciones permanentes y seis casos que requieren contexto |
| Sin solicitud registrada | 66 | Una clase ausente y 65 métodos no públicos o ausentes |
| Total | 488 | GET y HEAD de una misma ruta se agrupan |

Las 66 coinciden por métodos, URI y acción con [las excepciones heredadas de 9.5.3](../review-route-coverage/acciones.tsv) y con el control AdminRouteCoverageTest. Son 61 GET/HEAD, dos PUT y tres DELETE. No se ejecutaron esos destinos. Las nueve rutas incompletas de [10.15](../verify-remaining-reads/informe.md) son adicionales. Hay por tanto **75 rutas con impedimento estructural o de autorización constatado**. No implica que las 75 se usen actualmente ni que las otras 413 estén plenamente aceptadas.

Los otros seis casos de solo 4xx son categories.edit, categories.move, product-patterns.status, products.edit, stock-movements.edit y verification.verify. Los cuatro primeros necesitan escenarios positivos directos sobre registros propios. En stock hay un defecto adicional ya reproducido. EmailVerificationTest::test_email_can_be_verified verifica la redirección y el cambio en base de datos. Event::fake() impide que el observador ordinario registre ese éxito. Los 500 mezclados con éxitos en contenidos, empresas y formularios externos deben interpretarse con sus escenarios de fallo. El estado aislado no demuestra la causa.

## Prioridades propuestas

El orden siguiente es una recomendación de revisión. No modifica las decisiones funcionales ni habilita acciones.

### 1. Riesgos de datos y permisos antes de usar datos compartidos

| Evidencia | Riesgo pendiente | Criterio de resolución |
| --- | --- | --- |
| [10.8](../verify-user-operations/informe.md) | users.destroy conserva la baja global del usuario y de contactos CRM en otras empresas. No se ejecutó esa baja compartida | Decidir entre desvinculación local y baja global. Probar dos empresas y conservación del historial antes de habilitar el caso compartido |
| [10.4](../verify-crm-accounts/informe.md) | destroy.own no comprueba titularidad. update.own requiere además el permiso general. La conversión no replica los permisos del formulario y abrir la edición puede crear o restaurar empresa | Acordar la matriz propietario, tercero y administrador y comprobar los efectos de GET y de cada escritura |
| [10.9](../verify-category-operations/informe.md) y [10.11](../verify-company-administration/informe.md) | El asignador no comprueba la pertenencia del destino. company-modules.toggle no exige el permiso ni el nivel y estado que limita la pantalla | Determinar destinos permitidos y autorización de contratación. Probar solicitudes directas, tipo no válido y empresa ajena |
| [10.3](../verify-contact-data/informe.md), [10.8](../verify-user-operations/informe.md) y [10.14](../verify-remaining-writes/informe.md) | Maestro compartido, imágenes y gestión de miembros con permisos heredados. La admisión a una lista no garantiza consentimiento vigente al exportar | Mantener separada la decisión sobre el maestro global. Resolver la retirada de consentimiento antes de una sincronización real con Brevo |

### 2. Bloqueos de flujos y cobertura positiva

- [10.10](../verify-stock-movements/informe.md). El formulario usa s, r, x, y. El modelo acepta +, - y T. El alta real y la lectura con filas presentan errores ya diagnosticados. Definir devolución interna y equivalencias sin reinterpretar históricos. Probar alta, listado, edición y exportación con datos. Un listado vacío y la persistencia directa del modelo no validan el formulario.
- [10.15](../verify-remaining-reads/informe.md). Siete rutas de patrones de presupuesto, presupuestos, presupuestos de proveedores, albaranes, efectos, facturas y vehículos carecen de seis clases de validación. Pedidos y órdenes de trabajo comparten OrderFilterRequest con autorización siempre negativa. Confirmar alcance por módulo antes de implementarlas. Exigir escenarios positivos, aislamiento y denegación para cada función recuperada.
- De las 66 excepciones heredadas, revisar primero accounting-account-types.destroy, companies.select-form y marketing-campaigns.show por sus referencias directas. Las otras cuatro escrituras son accounting-accounts-usages.destroy, user-companies.signature.delete, customers.update y providers.update. Las fichas comerciales usan companies.update. Determinar uso real antes de retirar o conectar rutas. Revisar también la referencia accounts.delete del formulario contable de [10.5](../verify-accounting-accounts/informe.md).
- Verificar la plantilla original storage/app/templates/contactos-import.xls antes de ofrecer su descarga. Faltaba en la copia local. La prueba con archivo sintético comprueba el transporte, no el documento real. La muestra XLSX de 600 filas es independiente.
- Añadir los cuatro recorridos locales positivos pendientes de categorías y productos. Registrar por separado la verificación correcta de correo y comprobar caducidad. Mantener la lista de excepciones hasta disponer de evidencia funcional.

### 3. Diferencias conocidas y operación

- [10.6](../verify-financial-catalogs/informe.md) y [10.7](../verify-geography-units/informe.md). Conservar las reglas de modos históricos, padres inactivos y símbolos vacíos. Revisar duplicados concurrentes y frescura de exportaciones con caché.
- [10.9](../verify-category-operations/informe.md). categories.bulk devuelve 204 sin acción. Los listados de usuarios, productos y proyectos pueden mostrar sectores. Persisten aplicación parcial y restricciones al retirar categorías inactivas.
- [10.12](../verify-access-administration/informe.md). El permiso module_* conserva su nombre tras renombrar el módulo. Super Admin mantiene la gestión de su propio rol. Revisar recuperación administrativa y correspondencia entre permisos y módulos.
- [10.13](../verify-content-administration/informe.md) y [10.15](../verify-remaining-reads/informe.md). La ayuda no filtra fechas. Se probó el fallo de publicación, no un fallo de commit posterior al reemplazo del JSON. Verificar concurrencia y cambios de imágenes con igual fecha, recuento e identificador máximo.

## Reproducción y siguiente decisión

En una copia desechable del commit indicado, sin archivos de entorno ni configuración cacheada del proyecto, comprobar entorno testing, URL local, caché y sesión en memoria, correo simulado y comunicaciones externas bloqueadas. Ejecutar php vendor/bin/phpunit --do-not-cache-result en ambos motores por separado. Confirmar el directorio y puerto de MySQL antes y después. Para medir SQLite, registrar mediante RequestHandled únicamente métodos declarados, URI de plantilla y estado. Cruzar esos campos con el router por métodos y URI. La resolución se determina por existencia de clase y método público. Priorizar en la clasificación 2xx, luego 3xx, luego 5xx y finalmente 4xx. No almacenar cargas, identificadores reales ni credenciales.

Quedan ocho tareas abiertas en [el cambio principal](../refactor-laravel13-php84/tasks.md), apartados 1.1, 1.5, 2.4, 2.5, 3.1, 3.2, 3.3 y 3.5. Conservar los controles de [preproducción](../prepare-crm-staging/informe.md) sobre editor y SheetJS, compilación limpia, CSRF, trabajos y reintentos, paridad visual, rendimiento y reversión. Recomiendo tratar primero la baja de usuarios compartidos y la titularidad CRM con decisiones explícitas y pruebas aisladas. Sin archivo, fusión ni despliegue.
