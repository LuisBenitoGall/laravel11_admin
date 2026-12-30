# 13.7.2 · Entrega local para un futuro ensayo

**Conmutación pendiente.** El responsable confirmó que no existe todavía preproducción y autorizó exclusivamente preparar y verificar la candidata local. No se ha desplegado, transferido el archivo, modificado el sitio de Laragon ni utilizado la base del CRM.

## Identidad y localización

- Rama refactor_laravel13. Revisión e1aa686bfed1a9f2cf31f12eea7752e9fe5b2406, árbol limpio al inicio.
- Archivo privado storage/framework/crm-check-41/local172/laravel11_admin-e1aa686b.tar.gz, 14 603 309 bytes. Se guarda fuera del índice de Git, en almacenamiento temporal local que puede limpiarse. El commit documental no transporta el binario.
- [SHA-256 del archivo](laravel11_admin-e1aa686b.tar.gz.sha256) registrado también junto a la entrega. Comprobar antes de extraer. El hash identifica esta compresión, no garantiza que otra compresión tenga las mismas fechas o metadatos.
- Huella del inventario ordenado de archivos y contenidos, calculada por [verify.cjs](verify.cjs), 09a9a947e126ee6890a4aec36886712174bed31a4ef5faa73b674ea6d7fc30b1.

## Construcción y alcance

Se contrastaron los bloqueos y manifiestos con [13.7.1](../patch-release-dependencies/informe.md). Desde a4d468c4 solo cambiaron los dos bloqueos y documentación de OpenSpec. Se verificaron 1135 archivos de código, recursos y pruebas frente a ambas copias ensayadas, normalizando finales de línea. La entrega excluye las pruebas y añade los archivos de configuración de construcción.

1. Desde la raíz, generar un tar con git archive del SHA anterior usando las rutas de sources de verify.cjs. Extraer dos veces en directorios privados nuevos build y clean, sin archivos de entorno, public/hot ni caché de configuración.
2. En build usar PHP 8.4, Composer sin red, composer validate --no-check-publish, composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-scripts --no-plugins, composer check-platform-reqs --no-dev, npm ci --offline --ignore-scripts --include=dev --no-audit --no-fund, npm ls --all y npm run build. Se usaron cachés locales previamente disponibles, sin actualizar dependencias.
3. Copiar solamente public/build y bootstrap/ssr desde build a clean. Ejecutar node openspec/changes/prepare-infrastructure-rehearsal/verify.cjs con el directorio limpio y la referencia storage/framework/crm-check-41/candidate171 como argumentos. Comprimir el árbol limpio con tar -czf, extraer en un tercer directorio nuevo y repetir la comparación antes de instalar nada.
4. Las dos verificaciones coincidieron. Se validaron 1076 archivos de origen contra los objetos Git y 476 archivos compilados contra la entrega probada en 13.7.1. Total de 1552 archivos sin entradas añadidas, enlaces, dependencias instaladas, sesiones, logs ni archivos de entorno. Los JSON versionados forman parte del origen. No sustituir almacenamiento persistente del entorno con ellos.
5. Para comprobar la instalación, repetir en la extracción los pasos de dependencias del punto 2 sin recompilar. Al usar SSR conservar disponibles las dependencias externas de Node, incluidas React e Inertia que aquí figuran en devDependencies. No usar npm ci --omit=dev para este perfil. El archivo requiere instalación y configuración específicas del futuro destino.

## Límites

- Se conserva la advertencia de versión abierta de plesk/ext-laravel-integration y las advertencias de Sass. Vite deja referencias para resolución en ejecución. Se encontró public/img/logo/logo-rft-landscape.jpg, pero no us.svg, modal-bg.png ni los cuatro fondos sidebar/img-1.jpg a img-4.jpg bajo public. Comprobar su uso con el tema y el servidor de destino antes de aceptar la interfaz.
- Se conserva la evidencia de regresión, auditorías y riesgos del [ensayo de 13.7.1](../patch-release-dependencies/informe.md). No se repitieron PHPUnit, las auditorías remotas ni la conmutación local en esta preparación. El artefacto reconstruido coincide con los archivos de aplicación y compilaciones de esa revisión.
- No se ejecutaron migraciones, cron, trabajos de negocio ni comunicaciones externas. No se autoriza el paso a 13.8. Ver [requisitos de entrada](entrada.md).

## Resultado de la instalación extraída

Se verificó SHA-256 del archivo y se comprobó que la instalación no alteró manifiestos ni bloqueos. Composer sin desarrollo, requisitos de plataforma, npm ls --all y render SSR del panel sintético correctos. En testing con SQLite en memoria y salidas bloqueadas pasaron package:discover y las cachés de configuración, eventos, rutas y vistas. Se limpiaron las cachés de ensayo.

route:list devolvió código 1 por la ausencia ya conocida de MarketingController. La inspección directa del router mediante routes137.php.txt de 13.7 dio 492 rutas antes y después de cachear con la misma huella f582034e6531319bb7fb77317af000e0a5564cec6cd145b5e0ea55df748d3d2e de 13.7.1. El ensayo no resuelve las limitaciones funcionales previamente documentadas.
