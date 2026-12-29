# 13.3 · Dependencias y riesgos residuales

Base 9e828118 de refactor_laravel13. Revisión privada en PHP 8.4.27 y Laravel 13.49.0. El [dictamen de 12.6](../assess-release-readiness/informe.md) corresponde a la candidata anterior. La nueva huella de composer.lock sustituye a la de esa candidata para los ensayos siguientes.

## Auditorías de los bloqueos

| Perfil | Antes | Después |
| --- | --- | --- |
| Composer completo | 8 avisos y 5 paquetes abandonados | 0 avisos y 5 paquetes abandonados |
| Composer sin desarrollo | 8 avisos y 0 abandonados | 0 avisos y 0 abandonados |
| npm completo y sin desarrollo | 1 aviso bajo por perfil | Sin cambio de bloqueo, mismo riesgo aceptado |

El [desglose de avisos de Composer](avisos.tsv) identifica tres de gravedad alta, tres media y dos baja. Solo cambió la sección packages del bloqueo. Se actualizaron egulias/email-validator 4.0.4 a 4.0.7, league/commonmark 2.11.2 a 2.12.1, nesbot/carbon 3.16.1 a 3.17.0, nette/utils 4.1.6 a 4.1.7 y predis/predis 3.8.2 a 3.9.0. La resolución de esos cinco paquetes no era compatible con doctrine/lexer 3.0.1. La versión corregida del validador exige ^3.0.3. Se actualizó únicamente esa dependencia adicional a 3.0.3. No se modificaron los rangos, las dependencias de desarrollo ni los manifiestos.

- composer.lock SHA-256 2420742A4A368155A9873A420A3E807E470F4A724466B0199F26DDD0903CB3C2
- package-lock.json SHA-256 8D26B1FD619F80AF392430273413781A00D69F5AA32781CF9EB39967D81841AB

La auditoría completa de Composer sigue devolviendo código 1 por los cinco paquetes abandonados de desarrollo. Son dragon-code/contracts, dragon-code/support y laravel-lang/native-country-names, native-currency-names y native-locale-names. Producción devuelve 0. Se conserva el aviso de validación por la restricción abierta de plesk/ext-laravel-integration y el de obsolescencia de ESLint 9.39.5. Revisarlos en un cambio independiente. No se silenció ninguna advertencia ni se aplicó una actualización general.

## Editor y exportaciones

El responsable acepta expresamente el riesgo residual de [GHSA-fq5x-7292-2p5r](https://github.com/advisories/GHSA-fq5x-7292-2p5r) en react-draft-wysiwyg 1.15.0 con la configuración actual. npm indica gravedad baja sin corrección disponible y devuelve 1 en ambos perfiles. Textarea limita la barra a formato, listas, enlaces e historial. La [prueba de Chromium](../secure-crm-dependencies/smoke.cjs) falla si reaparece el control de incrustación. Comprobó también conservación de enlace y negrita, creación de lista, deshacer, PDF con tabla y escritura y reapertura de XLSX con acentos. Todos los recursos de red del navegador se bloquearon. Se verificaron immutable 3.8.4 en draft-js y linkify-it 5.0.2 en el editor.

La aceptación se limita a este editor y configuración. Revaluar ante un cambio de versión, controles o tratamiento de HTML. No acredita la seguridad de cualquier contenido pegado ni sustituye la descarga desde cada pantalla. No se habilitó contenido incrustado.

El archivo de SheetJS 0.20.3 se descargó por separado del origen fijado en package-lock.json y coincidió con su SHA-512. La instalación npm desde caché no dependió de esa descarga. Conservar disponibilidad del archivo o caché verificada en la entrega.

## Reproducción privada

1. Comparar hashes de manifiestos y bloqueos y utilizar directorios nuevos sin configuración real. Ejecutar composer audit --locked --format=json con y sin --no-dev y npm audit --json con y sin --omit=dev. Leer por separado advisories y abandoned. Las cifras se refieren a esta consulta, deben revalidarse antes de publicar.
2. Para reproducir la resolución desde el bloqueo anterior, simular composer update egulias/email-validator league/commonmark nesbot/carbon nette/utils predis/predis doctrine/lexer --dry-run --no-install --no-scripts --no-plugins. En la entrega instalar el bloqueo verificado sin actualizar.
3. En una segunda carpeta vacía se instalaron desde caché los 101 paquetes de producción con composer install --no-dev --prefer-dist --optimize-autoloader --no-scripts --no-plugins. Pasaron composer validate --no-check-publish y composer check-platform-reqs --no-dev. Se verificó la carga de Laravel. En la copia de pruebas se instalaron además las dependencias de desarrollo y se verificó la plataforma completa.
4. npm ci --offline --ignore-scripts --include=dev --no-audit --no-fund, npm ls --all y npm run build finalizaron correctamente. Existen los 267 recursos únicos referenciados por el manifiesto y la entrada SSR. Con CHROME apuntando a Chrome local ejecutar node openspec/changes/secure-crm-dependencies/smoke.cjs. La compilación cliente y SSR se realizó con el bloqueo npm intacto antes del ajuste PHP.
5. Repetir PHPUnit sin filtros en copias verificadas según el [protocolo integral](../stabilize-crm-release/regresion.md). Para comparar con 9e828118 reconstruir la revisión anterior solo en aislamiento. Recuperaría los ocho avisos. No promoverla automáticamente.

## Resultado de la regresión

En la copia aislada se verificaron los 1116 archivos de referencia incluido el nuevo bloqueo. MySQL 8.4.3 desechable completó 468 pruebas con 7230 aserciones y se confirmó su cierre. En SQLite en memoria pasaron 467 con 7210 aserciones. La única omisión es la prueba de notas históricas sin empresa de ContactDataTest, superada en MySQL. Mismos recuentos que en 13.2.

El árbol local se sincronizó sin red, complementos ni scripts. Composer confirmó seis actualizaciones, cero altas y cero bajas. La plataforma y las versiones instaladas coinciden con el bloqueo comprobado. No se repitió la navegación completa ni se ejecutaron procesos compartidos. Sigue pendiente la regresión integral de 13.6.1.
