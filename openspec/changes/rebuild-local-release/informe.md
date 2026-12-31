# 13.7.2.C · Regeneración local de la entrega

Rama refactor_laravel13, revisión 3d83d01b015b31b610345a646119a353c3d0a88f. La nueva candidata incorpora los tres cambios de Sass y MarketingController de [13.7.2.B](../resolve-release-references/informe.md). El método index de Marketing sigue pendiente. La conmutación de preproducción requiere cumplir los [requisitos de entrada](../prepare-infrastructure-rehearsal/entrada.md) y obtener autorización.

## Reproducción

1. Desde la raíz de laravel11_admin preparar tres directorios vacíos y privados para construcción, ensamblado y verificación. Usar git archive con el SHA indicado y la lista sources de [verify.cjs](verify.cjs). Extraer el tar de origen en los dos primeros directorios. Verificar que no se heredan entornos, public/hot o configuración cacheada.
2. En la copia de construcción, seguir la [instalación sin red de 13.7.2.A](../prepare-infrastructure-rehearsal/informe.md) con los bloqueos versionados y ejecutar npm run build. Copiar solamente public/build y bootstrap/ssr al ensamblado. No copiar vendor, node_modules, logs ni cachés.
3. Ejecutar node openspec/changes/rebuild-local-release/verify.cjs desde la raíz con dos argumentos, el directorio limpio y la referencia storage/framework/crm-check-41/candidate173 de 13.7.2.B. El control compara los archivos contra los objetos Git, los compilados contra la referencia, las entradas del manifiesto y las seis URL retiradas. Comprimir con tar -czf y extraer en el tercer directorio. Repetir el verificador antes de instalar dependencias. La huella del archivo corresponde a la compresión concreta, la del inventario corresponde al contenido.
4. En la extracción verificada instalar desde los bloqueos sin recompilar. Composer requiere el perfil sin desarrollo. Node necesita el perfil completo para las dependencias externas de SSR, incluidas React e Inertia. Los comandos de generación del paquete no son instrucciones para sustituir almacenamiento persistente ni ejecutar migraciones en un servidor.
5. Con la configuración de pruebas verificada, SQLite en memoria y conexiones externas bloqueadas, ejecutar el control SSR del panel, package:discover y las cachés de configuración, eventos, rutas y vistas. Ejecutar route:list en texto y JSON antes y después y comparar los inventarios normalizados de routes137.php.txt. Limpiar solo las cachés del ensayo.

## Alcance

El paquete se conserva fuera de Git en storage/framework/crm-check-41/local174. Es almacenamiento local temporal. La revisión documental no incluye el binario. Se comprobó el SHA-256 de la entrega histórica e1aa686b y se mantuvo el archivo. No se repitieron las suites completas de 13.7.2.B ni las auditorías de 13.7.1. No hubo publicación, conmutación ni acceso a producción.

## Archivo y huellas

- laravel11_admin-3d83d01b.tar.gz, 14 603 096 bytes. [Suma SHA-256](laravel11_admin-3d83d01b.tar.gz.sha256) verificada al finalizar la extracción.
- SHA-256 del inventario de contenidos ordenado, 204b4b542fe39f1710114b05ef0f5a36c2f84d2f7f0eadb3d04e14783efdbcfd.
- composer.lock conserva 072506B980CD60BFE6DF9070E504D3885DD8E28858546BA374AB53B215758297.
- package-lock.json conserva A56571A01AEB2F7ED3BFAF92A97406C51A2873679EF2FDCAC45C1CF89D2AB191.

Ensamblado y extracción contienen exactamente 1553 archivos. Los 1077 archivos de origen coinciden con Git y los 476 compilados con la referencia privada de 13.7.2.B. Se localizaron los 267 recursos del manifiesto y el bundle SSR. Ningún CSS contiene las seis referencias retiradas. Vite mantiene el aviso del logotipo que sí está en public/img/logo/logo-rft-landscape.jpg, además de advertencias de Sass. Composer mantiene la advertencia de versión abierta de plesk/ext-laravel-integration.

## Prueba de la instalación extraída

Instalación correcta desde los bloqueos con PHP 8.4 sin dependencias de desarrollo y npm con dependencias de construcción. Los manifiestos y bloqueos no cambiaron. Se verificaron requisitos de plataforma y npm ls --all. El render SSR del panel sintético, el descubrimiento de paquetes y las cachés de configuración, eventos, rutas y vistas pasaron.

Artisan route:list en texto y JSON finalizó correctamente antes y después de cachear. El inventario normalizado de 492 rutas mantiene la huella f582034e6531319bb7fb77317af000e0a5564cec6cd145b5e0ea55df748d3d2e de 13.7.2.B. Se limpiaron las cachés del ensayo.
