# 13.7 · Conmutación y reversión en local

**Resultado local satisfactorio. Preproducción y promoción pendientes.** La autorización cubre solamente el ensayo en laravel11_admin con datos sintéticos. No hubo cambios de sitio en Laragon, infraestructura, main ni producción.

| Referencia | SHA |
|---|---|
| Anterior | 385f0553a0bb860e87cdcba60bddb4c74e45b6f2 |
| Candidata | efe07018633d00e821cefc84629bf390ff3d2951 |
| SHA-256 composer.lock | 2420742A4A368155A9873A420A3E807E470F4A724466B0199F26DDD0903CB3C2 |
| SHA-256 package-lock.json | 8D26B1FD619F80AF392430273413781A00D69F5AA32781CF9EB39967D81841AB |

Se verificaron raíz, rama refactor_laravel13 y árbol limpio antes de preparar el cambio. Las dos referencias usan Laravel 13 y comparten los bloqueos. Las diferencias de aplicación están en Bank y Currency. Este ejercicio no mide una vuelta a Laravel 11.

## Resultado de la maniobra

Una entrada local en 127.0.0.1 puerto 18764 eligió el directorio de cada petición PHP CGI. Dos entregas sin dependencias PHP de desarrollo usaron la misma clave efímera, base SQLite privada y directorio privado de sesiones. Chrome inició sesión con un Super Admin sintético en la entrega anterior. Un encabezado del adaptador comprobó el destino efectivo al consultar salud y catálogos. No se reinició la sesión ni se restauró la base durante la vuelta.

| Estado | Salud | Campaña propia | Otra empresa | POST sin token | Tiempo local |
|---|---:|---:|---:|---:|---:|
| Anterior | 200 | 200 | 403 | 419 | referencia |
| Candidata | 200 | 200 | 403 | 419 | 6073 ms |
| Anterior recuperada | 200 | 200 | 403 | 419 | 5647 ms |

Una medición por sentido, sin umbral acordado. Incluye la selección del destino, las peticiones de comprobación y el cálculo de la huella de datos. No mide indisponibilidad ni garantiza tiempo de recuperación operativo.

1. Antes del cambio se copió la base cerrada y un archivo sintético a un directorio de restauración separado. Se comprobó la integridad SQLite y se comparó la huella de tablas seleccionadas y archivo con el original.
2. La candidata inicializó ambos catálogos vacíos. La entrega anterior pudo leer y exportar las mismas 244 entidades bancarias y 299 divisas tras la vuelta. No se probó la inicialización de catálogos vacíos con la entrega anterior, que tiene el defecto documentado en 13.6.5.
3. Tras volver se conservó la huella posterior a las escrituras de empresas, campañas, productos, bancos, divisas, colas y archivo de control. Las tablas de trabajos y fallos estaban vacías. No se ensayó la reanudación de trabajadores ni la restauración de un almacén documental real.
4. El primer intento devolvió 401 en la candidata. El adaptador configuraba la sesión después de que un proveedor la hubiese resuelto. El ensayo definitivo configura la ruta al cargar la configuración, antes del arranque de proveedores. En preproducción hay que comprobar que ambos destinos usan efectivamente el mismo almacén y parámetros de sesión.

## Construcción y regresión

- Se reconstruyeron tres copias nuevas mediante git archive y los bloqueos, sin reutilizar vendor ni compilaciones. Composer validate, install y requisitos de plataforma correctos. Persiste la advertencia de restricción abierta de plesk/ext-laravel-integration. npm ci y build correctos. En ambas entregas npm ls --all y render SSR independiente del panel sintético correctos. Se verificaron 267 recursos del manifiesto en cada copia y la existencia del bundle SSR. Persisten advertencias de Sass y de referencias a banderas en compilación.
- package:discover y cachés de configuración, eventos, rutas y vistas correctos en ambas entregas. route:list sigue fallando por la ausencia de MarketingController. El inventario directo del router verificó 492 rutas en ambas entregas, idénticas antes y después de cachear, incluidas acciones y middleware. Las únicas adiciones a las 488 de 12.1 son las cuatro exportaciones de 13.6.4. No se reclasifican las 74 limitaciones históricas.
- PHP 8.4.27 y PHPUnit 12.5.37. SQLite en memoria con 475 aprobadas, 7971 aserciones y una omisión por notas históricas. MySQL 8.4.3 desechable con 476 aprobadas y 7991 aserciones. Se comprobó el directorio efectivo de MySQL en el puerto local 33877 y su apagado. Para dos pruebas con finales de línea distintos en Windows se comprobó el contenido de la copia frente a los objetos del commit.

## Bloqueos de promoción

Las auditorías completas y sin desarrollo devolvieron código 1. Composer señala un aviso medio en [giggsey/locale 2.10.0](https://github.com/giggsey/Locale/security/advisories/GHSA-jqqj-2495-wv6w). npm señala otro moderado en [ua-parser-js 0.7.40](https://github.com/advisories/GHSA-xmcr-vgrj-vxj8) y el aviso bajo de react-draft-wysiwyg ya aceptado en 13.3. No se actualizaron dependencias ni se extendió la aceptación anterior a los dos avisos nuevos.

La conmutación de infraestructura queda pendiente de destino autorizado, responsable, ventana, entrega real anterior, aislamiento comprobado y criterios de recuperación. El ensayo usa una selección por petición, sin tráfico concurrente ni procesos persistentes. Se ejecutó SSR por separado y se desactivó durante el cambio. No se certifican la hidratación SSR en el cambio, reinicios de consumidores, integraciones externas, carga representativa, la matriz visual completa en dos idiomas ni los tiempos del servidor real.

## Repetición local

1. Desde la raíz de la rama usar git archive de cada SHA y extraer en directorios nuevos previous137 y candidate137 dentro de storage/framework/crm-check-41. Preparar también qa137 desde la candidata. Apartar .env.example en las copias y rechazar cualquier entorno real, archivo hot o caché heredada. No reutilizar directorios de pruebas previas. Mantener el bloqueo de red de verify-marketing-navigation/ensayo/block.php.txt.
2. En las tres copias ejecutar composer validate --no-check-publish, composer install --prefer-dist --no-interaction --optimize-autoloader --no-scripts --no-plugins con --no-dev en las dos entregas y --dev en qa137. Usar COMPOSER_DISABLE_NETWORK=1 para la instalación desde caché. Ejecutar composer check-platform-reqs --no-dev en cada entrega, npm ci --offline --ignore-scripts --include=dev --no-audit --no-fund y npm run build. Contrastar los hashes. Ejecutar composer audit --locked y npm audit --package-lock-only completos y sin desarrollo aparte de la instalación.
3. En qa137 repetir la suite aislada de 13.6.6 con --do-not-cache-result --display-skipped. Con PHP en testing, SQLite en memoria, URL local, correo, caché y sesiones array y servicios bloqueados, usar [routes137.php.txt](routes137.php.txt) como routes137.php antes y después de las cachés, pasando nombres distintos para los dos JSON. Limpiar las cachés privadas antes del ensayo. Para SSR usar fix-panel-ssr/check-panel.cjs con la captura sintética del panel español de 12.5 como page94-es-panel.html en cada entrega.
4. Desde la raíz del proyecto ejecutar node openspec/changes/rehearse-release-switch/prepare.cjs. El generador reutiliza el adaptador de accept-forms-exports. Copiar snapshot137.php.txt a qa137 como snapshot137.php. Desde qa137 ejecutar pwsh -NoProfile -File ./switch137.ps1. Solo se admite el proyecto local, los directorios privados especificados, Chrome local y PHP 8.4. No usar credenciales reales. El script prepara fixtures con dependencias de desarrollo y usa PHP CGI de las dos entregas para las peticiones. Comprobar RESTORE OK, los tres VERIFIED, tiempos, PASS y cierre de puerto.
5. Repetir por separado los ensayos de verify-marketing-navigation/ensayo y accept-forms-exports en qa137. Para el control visual copiar los 46 HTML sintéticos page1205 de la muestra de 12.5 y visual137.cjs a candidate137. Ejecutar node visual137.cjs con CHROME apuntando al ejecutable local. Revisar visual1205.tsv, no solo el número de intentos. No versionar bases, entornos, sesiones, logs ni capturas del ensayo.

## Controles de navegador repetidos sobre efe07018

- Marketing completó 29 comprobaciones, seis respuestas HTML íntegras, historial atrás y adelante, cambio de empresa y revocación. Sin excepciones de página. Se bloquearon 24 peticiones externas.
- Nueve envíos en tres formularios y 66 descargas en 33 pantallas. Los registros agregados coinciden exactamente con [formularios](../accept-forms-exports/formularios.tsv) y [exportaciones](../accept-forms-exports/exportaciones.tsv) de 13.6.4. Dieciocho pantallas solo verifican el caso vacío. Los PDF se comprobaron por formato y en Productos también por contenido.
- [Muestra visual](visual.tsv). Se renderizaron 46 HTML sintéticos en Chrome 159 en español e inglés a 390 y 1440 píxeles. En 92 combinaciones no hubo desbordamiento del documento, excepciones de página ni activos compilados ausentes. Se detectó un control al borde en Contactos y Leads móviles en cada idioma. Este indicador incluye contenedores desplazables. Persisten cuatro errores de consola por captura con recursos externos bloqueados, como en 13.5. Se hizo una ronda sin certificar igualdad píxel a píxel.
- Se comprobó el cierre de los puertos 18764 y 33877. Los artefactos de prueba y sus datos privados quedan fuera del control de versiones.
