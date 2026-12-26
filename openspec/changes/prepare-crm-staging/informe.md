# 9.5.5 · Decisión de aceptación

**Candidata apta para preparar un ensayo privado controlado. Producción pendiente de aceptación.** No se ha intervenido en entornos compartidos ni se ha probado la conmutación de infraestructura. Ver [procedimiento y criterios de parada](preproduccion.md).

## Identidad de la candidata

Rama refactor_laravel13, commit `c6f06f98824172e348839321852b693e8621e41b`. La revisión documental anterior es 1092d1f8. La copia aislada coincide por SHA-256 en 1.097 archivos rastreados de app, bootstrap, config, database, lang, public, resources, routes, tests, manifiestos, bloqueos, artisan y configuración de Vite y PHPUnit. Los 41 archivos de pruebas están presentes. No hay diferencias en database/migrations frente a 7ce421ed. Esto no acredita el esquema de un servidor externo.

| Bloqueo | SHA-256 local |
|---|---|
| composer.lock | 6F653305171455B56A3391B91B56B27A71CCE63FF850D0613C5F4A710BD7C309 |
| package-lock.json | 8D26B1FD619F80AF392430273413781A00D69F5AA32781CF9EB39967D81841AB |

## Ensayos locales repetidos

Laravel 13.49.0 en PHP 8.4.27, PHPUnit 12.5.37, Node 26.13.0 y npm 11.20.0. Copia sin entorno real, clave efímera, correo y caché en memoria, servicios simulados y conexiones HTTP de PHP bloqueadas. Se verificaron la conexión y el inventario antes de las pruebas.

| Control | Evidencia |
|---|---|
| PHPUnit completo sin instrumentación | SQLite en memoria y MySQL 8.4.3 desechable, 264 pruebas y 3.065 aserciones por motor. Cierre del puerto MySQL confirmado |
| Cachés de configuración, rutas, eventos y vistas | Generación y retirada correctas. Las 487 rutas conservan métodos, URI, nombres, acciones, middleware y resolución |
| PHPUnit con cachés y SQLite | 10 pruebas y 1.198 aserciones correctas, filtro RouteContractsTest, AdminRouteCoverageTest, CostCenterCoverageTest y AuxiliaryRouteCoverageTest |
| Composer | validate, plataforma sin desarrollo y audit --locked --no-dev correctos. Sin avisos de vulnerabilidad. Auditoría completa con salida 1 por cinco paquetes abandonados de desarrollo |
| npm | ls --all correcto. audit completo y --omit=dev con salida 1 por un aviso bajo en react-draft-wysiwyg. Ningún aviso moderado, alto o crítico |
| npm run build | Cliente y SSR correctos. 264 entradas del manifiesto con archivo presente. Avisos de obsolescencia de Sass y siete referencias de imagen pendientes de resolución en ejecución |
| Cliente, SSR e historial | Acceso y panel HTTP 200 con reutilización del primer nodo y sin errores de página. Formulario visible, apertura de Mi cuenta y navegación contactos, panel, atrás y adelante en el mismo documento |
| Pruebas complementarias | PDF, XLSX y editor correctos. [Comparación móvil](movil.tsv) de 44 capturas nuevas frente a la referencia de 9.5.2, sin diferencias en 22 combinaciones de pantalla e idioma |

Se usaron las dependencias de la copia existente. No se repitió la instalación limpia. El control de archivos del manifiesto no resuelve los avisos sobre us.svg, modal-bg.png, sidebar/img-1.jpg a img-4.jpg y logo-rft-landscape.jpg. El último está versionado en public/img/logo.

## Reproducción y límites

- En una copia con protecciones equivalentes, ejecutar `php vendor/bin/phpunit --do-not-cache-result` en cada motor desechable. Para la prueba con cachés usar los comandos del procedimiento y el filtro indicado. No ejecutar las pruebas de escritura en la infraestructura compartida.
- Repetir [check-panel.cjs](../fix-panel-ssr/check-panel.cjs) y el [ensayo de historial](../fix-panel-ssr/informe.md) con los HTML sintéticos de 9.4 y la compilación vigente. Se comprobó también que no quedan importaciones de @inertiajs/inertia en resources/js. La comparación con la referencia y la corrección del panel permiten cerrar la tarea 2.3 del cambio principal.
- Chrome local con tráfico interceptado, recursos locales y respuestas auxiliares simuladas. Se comprobaron los elementos del formulario sobre HTML reproducido. No se ejecutó el comando E2E contra un servidor real. Repetir [mobile.cjs y compare.php](../verify-mobile-parity/informe.md) y [smoke.cjs](../secure-crm-dependencies/smoke.cjs). Se mantienen los desbordamientos heredados en ocho pantallas.
- Las pruebas no sustituyen un ensayo con datos de volumen representativo, credenciales de ensayo y la topología de red y procesos de destino.

## Condiciones pendientes antes de producción

1. **Aislamiento y rutas.** Revisar acceso entre empresas a edición, actualización y borrado de centros de coste. En [9.5.3](../review-route-coverage/informe.md), 276 rutas solo devolvieron 401 y cinco solo otros errores. Clasificar las 66 acciones heredadas, especialmente el borrado contable, el selector de empresa y la vista de campañas. No habilitar ni eliminar opciones sin decisión funcional.
2. **Datos y procesos.** Completar casos autenticados, sesión de verificación caducada, CSRF, trabajos y reintentos, integridad de datos e integraciones de ensayo. Revisar la retirada de consentimiento antes de permitir sincronizaciones reales en Brevo y mantener los demás límites de [9.4](../audit-crm-acceptance/informe.md).
3. **Dependencias y presentación.** Resolver o aceptar expresamente el [riesgo del editor](../secure-crm-dependencies/informe.md), comprobar aprovisionamiento de SheetJS, activos y experiencia visual con datos representativos.
4. **Operación.** Construir desde cero, comprobar umbrales de rendimiento acordados y ensayar conmutación y vuelta atrás. El arranque local anterior de Laravel 11 no prueba la reversión de infraestructura.

El cambio principal permanece abierto. No archivar, fusionar ni desplegar basándose exclusivamente en este resultado.
