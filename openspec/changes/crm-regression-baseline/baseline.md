# Referencia parcial de Laravel 11

Medición del 23 de diciembre de 2026. Código 749e4636, planificación 7ce421ed. Esta evidencia conserva resultados previos a la migración. No acredita la aceptación de la fase 4.

## Condiciones de reproducción

- Extraer el código versionado en una copia desechable sin .env ni caché de configuración. Usar las dependencias locales ya instaladas, los manifiestos de servicios y paquetes y una clave efímera. No copiar datos del CRM.
- PHP 8.4.27, Laravel 11.48.0, PHPUnit 11.5.52, Node 26.13.0 y Vite 6.4.3. La versión PHP del servidor de producción no se ha verificado.
- Verificar tras el arranque el entorno testing, SQLite en memoria, correo, sesión y caché en array, almacenamiento local temporal y cola síncrona. RefreshDatabase prepara el esquema efímero. Bloquear las funciones de cURL, sockets salientes y mail, y desregistrar los protocolos HTTP, HTTPS, FTP y FTPS en el proceso PHPUnit.
- Ejecutar `php vendor/bin/phpunit --do-not-cache-result --log-junit baseline.xml` en la copia con las restricciones anteriores, antes de añadir las pruebas de esta fase. No usar la conexión de Laragon. No conservar informes brutos con rutas o datos sensibles.

## Inventario

- [routes.tsv](routes.tsv) recoge 486 registros de la colección de rutas en testing, incluidos paquetes. Se consultó el enrutador tras iniciar el kernel porque `route:list` falla al resolver MarketingController en routes/web.php, línea 672. Revisar marketing.index antes de decidir cualquier corrección.
- [inventory.txt](inventory.txt) enumera 169 archivos de páginas, 23 de comandos, 2 trabajos y 25 especificaciones. routes/console.php registra auth:clear-resets, session:prune y user:expiration cada minuto, además del comando inspire cada hora. No se ejecutó el planificador.
- [tests.tsv](tests.tsv) identifica cada prueba original y su resultado. Los inventarios no equivalen a una matriz completa de cobertura.

## PHPUnit original

115 pruebas, 245 aserciones, 51 aprobadas, 59 fallos de aserción, 5 errores y 83 avisos de obsolescencia de PHPUnit. Se descartó una primera medición que impedía a Guzzle crear el cliente simulado por desactivar allow_url_fopen junto a cURL.

| Grupo | Evidencia | Pendiente |
| --- | --- | --- |
| Fábricas | Una referencia a CountryFactory y dos a CrmContactFactory sin resolver | Revisar preparación de datos |
| Rutas | Dos errores por dashboard. Existe dashboard.index | Contrastar contrato y pruebas |
| Redirecciones | 14 respuestas 302 donde se esperaba 200, cuatro en lugar de 403 y cuatro en lugar de 422 | Revisar autenticación, permisos y sesión por caso |
| Otros | 21 comparaciones de cadenas fallidas y 16 aserciones adicionales | Clasificar individualmente |

## Documentos y empresa activa

Las tres pruebas originales de consulta, edición y eliminación entre empresas reciben 302. El usuario de prueba tiene rol Super Admin pero isAdmin es falso por defecto. En una segunda ejecución desechable se cambió únicamente la creación del usuario de DocumentGalleryTest para asignar isAdmin verdadero. Pasaron 5 de 8 pruebas. Las tres anteriores recibieron 200 en vez de 403. No se comprobó persistencia en ese diagnóstico. El usuario pertenecía a ambas empresas. No se infiere acceso a empresas ajenas a su membresía.

AppServiceProvider y DocumentPolicy conceden permisos anticipadamente al rol Super Admin. La especificación document-gallery-multi-company y la decisión del responsable exigen seleccionar antes la empresa titular, también para este rol. Tratar como defecto previo prioritario en un cambio separado. Verificar lectura, edición, borrado, descarga, vista previa, ausencia de mutaciones y acceso autorizado tras el cambio. No ampliar ni retirar privilegios globales sin evaluar los demás módulos.

Las pruebas nuevas CompanyContextTest y DocumentCompanyContextTest pasaron por separado del conjunto original, con 12 aserciones en total. Verifican renovación y limpieza del contexto, denegación para un usuario de panel sin Super Admin con permisos explícitos, conservación del documento y lectura permitida tras cambiar de empresa.

## Cliente y navegador

Ambas compilaciones, `vite build` y `vite build --ssr`, finalizaron correctamente. Siete referencias de imágenes quedaron sin resolver en compilación. Verificar su carga real. Compilar SSR no prueba que el servicio esté en funcionamiento.

Playwright con Chrome local, idioma es-ES y tráfico externo bloqueado contra PHP en 127.0.0.1. Se reprodujeron los cuatro controles de visibilidad del smoke de login mediante un script aislado. Tras un intento con espera de carga agotada, se esperó al campo de correo. HTTP 200 en [escritorio](login-1440.png) y [móvil](login-390.png). En ambos tamaños aparecieron errores React 418 y 423. La referencia es provisional, sin servidor SSR ni recursos externos. No se autenticó una cuenta real.

## Condiciones para cerrar

Investigar las diferencias antes de actualizar dependencias. Completar MySQL desechable, flujos autenticados, matriz de roles y módulos, simulación de integraciones y capturas por flujo. Mantener separadas las mediciones de referencia y las posteriores a cada corrección.

## Ampliación del inventario en 12.1

La [matriz de escenarios](../define-crm-acceptance/matriz.md), el [inventario de integraciones](../define-crm-acceptance/integraciones.md) y la [trazabilidad HTTP](../define-crm-acceptance/escenarios.tsv) complementan la referencia original. La evidencia de la candidata se conserva por separado en [12.1](../define-crm-acceptance/informe.md). No sustituye las mediciones de Laravel 11 ni cierra la aceptación visual.
