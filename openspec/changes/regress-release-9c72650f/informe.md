# Acta de regresión integral · 13.6.1

## Identidad y aislamiento

C:/laragon/www/laravel11_admin · refactor_laravel13 · 9c72650f7f10458d05f04f11549e99a2def65170. Estado limpio inicial. Frente a 7ce421ed, git diff --shortstat registró 13.120 archivos, 30.157 inserciones y 1.922.399 eliminaciones, incluida la retirada de archivos generados. Git omitió la detección exhaustiva de renombrados.

- composer.lock SHA-256 2420742A4A368155A9873A420A3E807E470F4A724466B0199F26DDD0903CB3C2
- package-lock.json SHA-256 8D26B1FD619F80AF392430273413781A00D69F5AA32781CF9EB39967D81841AB
- Windows, Git 2.56.0, PHP 8.4.27, Composer 2.10.3, Laravel 13.49.0, PHPUnit 12.5.37, MySQL 8.4.3, Node 26.13.0, npm 11.20.0, Chrome 159 y OpenSpec 1.16.0.

Se utilizó git checkout-index --all con prefijo privado nuevo y los 1.833 archivos del índice limpio. Se apartó la plantilla de entorno. Sin configuración heredada ni cachés iniciales. Se cotejaron los objetos de Git normalizando finales de línea. Tras ejecutar la comparación solo diferían los dos TSV históricos regenerados en la copia, recogidos aquí como áreas y escenarios. Los originales del repositorio se conservaron.

Aplicación en testing, clave efímera, discos locales de la copia, correo array, colas simuladas o locales, servicios externos bloqueados, datos sintéticos, URL de navegador 127.0.0.1:18764. SQLite en memoria o copias privadas y MySQL desechable en 127.0.0.1:33961. No se usaron proveedores reales de negocio ni procesos compartidos.

## Construcción y rutas

Composer validate --no-check-publish, install --prefer-dist --no-dev --optimize-autoloader y luego install --prefer-dist con desarrollo, ambos sin plugins ni scripts, desde caché. check-platform-reqs pasó para ambos perfiles. composer audit --locked y npm audit --package-lock-only completos y sin desarrollo. Cero avisos de seguridad Composer, cinco paquetes abandonados solo en desarrollo. En npm persiste un aviso bajo de react-draft-wysiwyg en ambos perfiles, aceptado en 13.3. Sin cambios en los bloqueos.

npm ci --offline --ignore-scripts --include=dev --no-audit --no-fund, npm ls --all y npm run build correctos. Verificados 267 recursos únicos de manifest.json y bootstrap/ssr/ssr.js. Persisten advertencias de Sass y referencias a banderas pendientes de resolución en ejecución.

Pasaron package:discover y las cachés config, event, route y view de Artisan, seguidas de su limpieza. Se repitió config:cache con rutas relativas privadas tras un error de tempnam con las rutas absolutas del ensayo. route:list sigue fallando por MarketingController ausente. Se inspeccionó app('router')->getRoutes() antes y después. Los 488 métodos, URI y nombres coinciden con 12.1. Acciones y middleware coinciden entre ambos estados. Solo diez rutas sin nombre reciben identificadores internos generated:: al cachear.

## Pruebas y alcance

PHPUnit sin filtros con --do-not-cache-result y observador de RouteMatched, QueryExecuted y RequestHandled de 12.3. SQLite registró 470 casos y 7.318 aserciones, 469 aprobados y una omisión por notas históricas sin empresa. MySQL completó los 470 con 7.338 aserciones y se cerró. Las siete diferencias entre motores son los recorridos de esa prueba. Hubo 1.925 y 1.939 solicitudes respectivamente. Los 14 estados 500 por motor corresponden a errores inducidos comprobados por las pruebas. Los 27 estados 501 corresponden a los nueve listados incompletos.

[Áreas](areas.tsv) y [escenarios](escenarios.tsv) según el observador de 12.3. Cada firma muestra estados, excepciones de validación y cantidades de insert, update, delete y replace. Se registraron 423 rutas distintas por motor, las 414 operativas inventariadas y nueve 501. Una petición observada puede ser una denegación. El área 17 se contrasta por inventario. Se conservan las [74 limitaciones](../classify-release-limitations/limitaciones.tsv) separadas. Los [siete escenarios sustituidos](sustituidos.txt) de 12.1 corresponden a destinos de categorías y selector GET cambiados en 13.2. Se conservaron en el contraste aparte de las 27 combinaciones nuevas. Tres combinaciones previas cambiaron sus estados por el 405 del selector y la autorización adicional al guardar cuentas desde empresas.

El ensayo adicional de Brevo superó 28 pruebas y 128 aserciones, con retirada de consentimiento, fallos, repetición manual y queue:work brevo --queue=brevo --once en SQLite en memoria, HTTP simulado. No acredita entregas del proveedor real.

## Navegador y archivos

Acceso básico con Chrome y Laravel en loopback. Pasaron 23 controles de la prueba de 12.2, incluidos CSRF, renovación, acceso local, denegación ajena, cambio A/B y revocación. Se bloquearon solicitudes externas. En SSR español se conservaron el formulario de acceso y el primer nodo del panel al hidratar, sin excepciones. Apertura del menú e historial Contactos → Panel → atrás → adelante correctos. Muestra puntual con HTML local, en ms, navegador hasta load 130 acceso, 111 panel, 149 contactos. Render SSR local de acceso 53 y panel 597, ambos HTTP 200. No son mediciones de producción.

[Resultados visuales](visual.tsv). Las 92 combinaciones de 12.5 en español e inglés, 390 y 1440 px, pasaron dos veces. Coincidieron los 92 pares de PNG por SHA-256. Respecto a 13.5 coincidieron directamente 90. En las dos capturas de edición de cuenta inglesa la fábrica generó otro nombre comercial. Al sustituir solo ese dato sintético por el anterior coincidieron también ambos PNG. Sin desbordamiento de documento ni excepciones JS en la matriz. Persisten cuatro errores de consola por captura con recursos externos bloqueados. Se conservan 28 respuestas operativas y 18 avisos 501 por combinación de idioma y pantalla. Los siete casos del menú de 13.6.A pasaron, con 61 enlaces en orden, grupos sin rutas y exclusión individual de pedidos al retirar temporalmente su destino en el navegador.

Las pruebas de editor, XLSX y PDF de secure-crm-dependencies pasaron. En Chrome, sobre el listado de productos, se interceptó filtered-data con la respuesta de Laravel para diez productos sintéticos. Se descargaron Excel y PDF en español e inglés. Al reabrir cada XLSX se validaron cabecera, diez filas y artículos. En cada PDF se comprobaron firma, fin y diez artículos en el contenido, sin comprobar maquetación impresa. No se extendió esta prueba a todos los exportadores. La plantilla XLS original pendiente en 12.6 no fue aportada.

## Rendimiento del kernel

[Mediciones](mediciones.tsv). Por ronda se hicieron 102 peticiones y 240 aserciones según el protocolo de 13.4. Medianas de cinco peticiones tras calentamiento. Dos rondas en la candidata, la segunda sin otros ensayos simultáneos. Control adicional en la copia de trabajo aislada de 13.4 reutilizada en fases posteriores, con los mismos bloqueos. No equivale a reconstruir el código histórico. Las consultas y los hashes del JSON de productos coinciden con 13.4. A 50 productos se mantienen 16 consultas en el listado y 11 en la exportación.

Las once pantallas fueron más lentas en ambas rondas que en la medición histórica, también al repetir el control hoy. El listado de 50 productos pasó de 54,68 ms históricos a 85,85 y 92,40 ms, con 77,37 ms en el control actual. La exportación pasó de 33,36 a 47,67 y 42,34 ms, con 44,95 ms en el control. Sin cambios en app, routes, config ni bloqueos desde 2ab82c44. La variabilidad local no explica por sí sola todas las diferencias. Sin umbral acordado ni ensayo de carga concurrente, queda pendiente evaluar tiempos en condiciones comparables.

## Incidencia de navegación en Marketing

En el primer intento se usó por error el perfil de 12.2, sin permiso de campañas. El resultado fue una redirección de denegación. Con la preparación de 12.3, el servidor respondió 200. Las ejecuciones directas con php -S sufrieron esperas agotadas a 30 y 120 segundos, un fallo al retroceder inmediatamente y cargas incompletas aun esperando el DOM. Se observaron conexiones anticipadas sin petición. No se determinó una causa única.

Se sirvieron los activos locales con Playwright y se interpuso un servidor Node de loopback en 18764 que solo reenvía solicitudes del ensayo a PHP en 18765. Se corrigió el manejo de conexiones cerradas del intermediario tras un intento fallido. Sin compresión, los controles de navegación, permisos y sesión pasaron pero falló el de errores de página. Se observaron ECONNRESET y TypeError al iniciar Inertia tras recarga e historial, incluso esperando networkidle.

En el ensayo final se comprimieron únicamente las respuestas HTML 200 que admitían gzip, comprobando la identidad byte a byte tras descomprimir en el servidor temporal y fijando Content-Length. Las respuestas y controles proceden de Laravel. Pasaron los [28 controles](marketing.txt), incluidos atrás, adelante, revocación y cero excepciones de página. Se bloquearon 24 solicitudes externas. Persistió un ECONNRESET en el intermediario. El widget CRM sin módulo devolvió 404 y los recordatorios sin acceso 403 como en 12.3. No se cambió la aplicación ni se exige gzip como solución. No se certifica la estabilidad del transporte sin reproducir el recorrido en un servidor representativo. Se confirmó el cierre de los puertos 18764, 18765 y 33961.

## Dictamen por revisión

Regresión ejecutada. Aceptación de entrega pendiente. No fusionar, desplegar ni iniciar 13.7 sin autorización. El resultado automatizado de ambos motores es favorable. Frente a 12.6 se han verificado el consentimiento y la cola aislada, las decisiones de 13.2, los bloqueos nuevos, el coste SQL del catálogo, el ajuste móvil y la protección del menú. Permanecen abiertos los siguientes puntos.

- QA y desarrollo deben aislar los cortes de navegación y contrastar tiempos en condiciones comparables con el servidor objetivo. Conservar evidencia sin comprimir y comprimida. Repetir la regresión si cambia la candidata.
- Producto y QA deben resolver la exposición de las 74 limitaciones, la baja contable visible, la plantilla original ausente y la cobertura pendiente de formularios y exportaciones. Los 13 destinos inexistentes quedan ocultos sin implementarlos.
- Operaciones debe preparar, tras autorización independiente, el entorno representativo, el consumidor dedicado y el ensayo de conmutación y reversión. No se comprobó infraestructura ni se enviaron datos a proveedores reales.
