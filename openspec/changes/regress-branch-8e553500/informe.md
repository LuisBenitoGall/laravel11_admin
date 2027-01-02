# 14.1.K — Regresión de rama y deuda técnica

## Revisión y límites

Se verificó 8e553500bc9de7934fcd2693d4f01a5a7e72d8fe en refactor_laravel13, con árbol limpio y un commit local por delante de la referencia remota conocida. No se consultó ni modificó GitHub. Todos los cambios de esta fase pertenecen a este expediente.

La copia aislada de laravel11_admin se reconstruyó con git checkout-index en storage/framework/crm-check-41/check141k. Se apartó la plantilla de entorno antes de arrancar la aplicación. Coincidieron con el árbol limpio los otros 2152 archivos tras normalizar CRLF. Los dos manifiestos de dependencias y sus bloqueos coinciden byte a byte. Se usaron PHP 8.4.27, Laravel 13.49.0, PHPUnit 12.5.37, Node 26.13.0 y Chrome 159 en Windows.

Entorno testing con claves efímeras, correo array, discos locales de la copia y servicios externos bloqueados o simulados. SQLite en memoria o en archivos privados. MySQL 8.4.3 inicializado sin configuración compartida, puerto dinámico de loopback y verificación del directorio de datos antes de crear el esquema de prueba. Se confirmó el cierre del proceso. Solo se consultaron los registros de dependencias para las auditorías. Sin producción, preproducción, proveedores de negocio reales ni conmutación.

## Reconstrucción

- Composer validate válido con advertencia por la restricción abierta de plesk/ext-laravel-integration. Instalación desde bloqueo y caché sin scripts ni plugins, primero sin desarrollo y luego con desarrollo. check-platform-reqs pasó en ambos perfiles. Auditoría en ambos perfiles sin avisos de seguridad. La completa devuelve código 1 por cinco abandonos de desarrollo, dragon-code/contracts, dragon-code/support y laravel-lang/native-country-names, native-currency-names y native-locale-names.
- npm ci --offline --ignore-scripts --include=dev --no-audit --no-fund, npm ls --all y npm run build correctos. Las dos auditorías de npm mantienen un aviso bajo en react-draft-wysiwyg. Se comprobó la ausencia del control de contenido incrustado, conforme a 13.3. Mantener el riesgo aceptado bajo seguimiento.
- 273 recursos únicos no vacíos en el manifiesto y entrada SSR presente. Persisten avisos Sass, tamaño de paquetes y resolución en ejecución del logo. La caché restringida inicial no permitió reconstruir dependencias y PHP marcaba bootstrap/cache como no escribible. Se repitió en la misma copia con acceso autorizado.
- package:discover, route:list y cachés de configuración, eventos, rutas y vistas, seguidas de limpieza en la copia. Las 492 rutas ordenadas por método, URI, nombre, acción y middleware coincidieron antes, durante y después. SHA-256 f582034e6531319bb7fb77317af000e0a5564cec6cd145b5e0ea55df748d3d2e, igual a la referencia de 14.1.

## Suite completa y alcance HTTP

| Motor | Casos | Correctos | Omitidos | Aserciones | Peticiones |
|---|---:|---:|---:|---:|---:|
| SQLite | 510 | 509 | 1 | 9188 | 2057 |
| MySQL | 510 | 510 | 0 | 9213 | 2073 |

PHPUnit sin filtros con observador de 12.3. Las siete diferencias de firma entre motores se explican por el único caso que SQLite no puede crear, la nota histórica con empresa nula. Las 16 respuestas 500 de MySQL corresponden a errores inducidos comprobados. Las 27 respuestas 501 corresponden a nueve listados sin implementación.

[Áreas](areas.tsv) y [contraste](contraste.tsv). Se mantienen las 1220 combinaciones de ruta y prueba de 13.6.1 y se añaden 54. Solo cambió una firma anterior en MySQL, la paginación añadida a la prueba de notas históricas. Cada firma muestra estados, excepciones de validación y cantidades de insert, update, delete y replace. La columna base_peticion_estados refleja la matriz de 12.1.

Cada motor recorrió 427 rutas distintas. Incluyen las 414 operativas de la matriz original, las cuatro exportaciones de 13.6.4 y nueve listados 501. Una denegación también cuenta como observación. El área 17 se contrasta por inventario. Las [74 limitaciones](limitations.tsv) se mantienen por separado, 65 sin declaración directa y nueve 501. No se detectaron altas ni bajas frente a su inventario.

## Navegador y ensayos adicionales

- Pasaron los cinco puntos de entrada de tests/Browser para Agenda, Google Calendar simulado, lectura y acciones de notas de ambas entidades. También pasaron paginación de movimientos, formularios de bancos, interacciones de consola y la prueba de editor HTML, XLSX y PDF. La prueba de TableExporter verificó 82 descargas en memoria, 82 vacíos y 60 errores sin descarga.
- Playwright comprobó el formulario de acceso con su prueba de humo, sustituyendo la carga de red por HTML generado por Laravel y recursos locales. El render SSR del panel y los siete casos del menú pasaron.
- En el ensayo directo con php -S la primera carga excedió el tiempo de espera. Con estáticos interceptados falló la comprobación inmediata de atrás. En el recorrido de aceptación de 13.6.2 sobre PHP-CGI y loopback se esperó la navegación completa. Pasaron 29 controles y seis comprobaciones de integridad de respuesta, incluidos autenticación, atrás, adelante, CSRF, permisos, cambio de empresa y revocación. Sesión de prueba con AUTH_STRICT desactivado según ese protocolo. No se atribuye el fallo inicial a una causa única.
- [Matriz visual](visual.tsv). Los generadores sintéticos pasaron 77 y 24 casos, 83 estados 200 y 18 estados 501 esperados. Se examinaron 23 vistas en español e inglés a 390 y 1440 px, 92 combinaciones. No hubo excepciones JS, recursos de compilación ausentes ni desbordamiento de documento. Se observaron cuatro mensajes de consola por captura con recursos externos bloqueados. En Contactos y Leads móviles el botón de nueva lista de marketing cruzaba el borde en ambos idiomas, como en 13.6.1. En las cuatro vistas se comprobó que su contenedor permite desplazarlo hasta quedar visible y accesible al puntero. No se realizó una comparación píxel a píxel.
- Brevo pasó 28 casos adicionales con 128 aserciones, incluido el consumidor de un trabajo sobre SQLite en memoria con HTTP simulado.
- [Rendimiento local](mediciones.tsv). Dos rondas de 102 casos y 240 aserciones cada una, una petición de calentamiento y mediana de cinco por muestra. Las 17 muestras mantienen las consultas SQL de 13.6.1. Con 1, 10 y 50 productos se mantienen 16 consultas en pantalla y 11 al exportar. Los tiempos no son un umbral de producción ni demuestran por sí solos una mejora atribuible a la rama.

## Formularios, exportación e incidencia abierta

Los [nueve casos de alta](formularios.tsv) coinciden con 13.6.4. Las [33 pantallas](exportaciones.tsv) devolvieron los resultados funcionales previstos tras 14.1.D. Hubo 30 descargas de 15 listados con datos y 36 avisos sin fichero para 18 listados vacíos. Coincidieron 44 huellas de HTML. Se releyeron los libros y se comprobaron cabecera y final de los PDF. En Productos se verificaron las filas y la exclusión de datos ajenos. El contenido de los demás PDF no se validó celda a celda.

**K-01 · Prioridad alta · Funcionalidades.** El comparador de frecuencias [exportaciones.cjs](exportaciones.cjs) terminó con código 1. Se esperaban dos respuestas en cada ventana y se registraron dos en Excel y tres en PDF. La prueba funcional pasó, el conteo HTTP no. No se modificó el umbral.

En una segunda sesión sintética se aisló la pestaña del módulo sin ejecutar los formularios. En Chrome se contaron los inicios de GET a functionalities/filtered-data. Esperar 3,5 segundos antes y después de cada clic y 3,5 segundos al final. Se observaron cinco inicios antes del primer clic, ocho en la ventana de Excel, seis en la de PDF y once en los intervalos posteriores sin interacción. Fueron 30 inicios y 29 respuestas 200 antes del cierre, sin errores JS y con ambos avisos correctos. Los tiempos determinan las cantidades. El defecto reproducible es que la consulta se repite en reposo.

[FunctionalitiesTab](../../../resources/js/Pages/Admin/Module/Partials/FunctionalitiesTab.jsx#L68) llama a onDeleted después de una lectura correcta. [Module/Edit](../../../resources/js/Pages/Admin/Module/Edit.jsx#L205) conecta ese callback a un incremento de refreshKey que cambia la clave y vuelve a montar la pestaña. El efecto de montaje repite la petición. El patrón ya existía en 2e8531f8. La revisión de 14.1.K no cambia la aplicación.

Propuesta de corrección separada. Una carga al abrir, ninguna adicional durante el reposo, una actualización tras alta o baja confirmada y una consulta por exportación. Comprobar selección de módulo, permisos, avisos y contenido en ambos formatos. Repetir la regresión antes de cerrar la candidata.

## Dictamen

**Regresión ejecutada con una incidencia abierta.** No se perdió ningún escenario de servidor registrado en 13.6.1. No se autoriza producción. La verificación no sustituye la conformidad de todos los flujos ni las mediciones comparables sobre infraestructura de destino. Consultar [reevaluación de deuda](deuda.md), [trabajo restante](pendientes.md) y [reproducción](reproduccion.md).
