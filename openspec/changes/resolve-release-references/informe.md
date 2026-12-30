# 13.7.2.B · Referencias gráficas y listado de rutas

Revisión de partida 53414bdc en refactor_laravel13. Se aplicaron los tres parciales Sass, la clase y la prueba de este cambio a dos copias limpias del commit. Se contrastaron sus hashes con los del árbol de trabajo. Sin cambios en manifiestos, bloqueos, rutas, permisos, traducciones ni componentes de React.

## Estilos

- Se retiraron las seis URL ausentes. Se conserva .bg-pattern con $modal-content-bg y la entrada de bandera y las cuatro variantes de barra con background-image en none. No se añadieron recursos ni se retiraron selectores.
- npm ci --offline --include=dev --ignore-scripts --no-audit --no-fund y npm run build correctos. En ambas compilaciones están presentes los 267 recursos del manifiesto. No hay referencias a las seis imágenes en los CSS generados. Persisten advertencias de Sass y el aviso de resolución en ejecución de /img/logo/logo-rft-landscape.jpg, cuyo archivo sí está en public.
- Chrome comprobó directamente los seis fondos en claro y oscuro. El color del modal se mantuvo en rgb(255, 255, 255) y rgb(33, 37, 41), respectivamente. La entrada conserva 45 px a la izquierda. Se contrastaron dimensiones, relleno, opacidad, posición y color de fondo. En el primer intento se bloqueó la carga de las fuentes externas al inyectar los estilos. La prueba definitiva excluye las mismas importaciones de Google Fonts de ambas muestras y bloquea la red.
- Se compararon 46 capturas HTML sintéticas en español e inglés, a 1440 y 390 píxeles. Los 92 PNG coinciden por SHA-256 con la ejecución final de 13.7.1. Las métricas coinciden con la [matriz de 13.7](../rehearse-release-switch/visual.tsv), incluidos los cuatro errores de consola por captura con recursos externos bloqueados. No hubo excepciones de página ni desbordamiento de documento.

## Artisan

Se declaró únicamente MarketingController. La ruta GET y HEAD admin/marketing mantiene el nombre marketing.index, el módulo settings y el permiso marketing. Por decisión del responsable, index sigue ausente y la pantalla continúa vacía. No se debe considerar funcional esta ruta. En el inventario histórico la incidencia pasa de clase ausente a método ausente. Se conservan las 65 rutas incompletas y los nueve listados con respuesta 501.

En la entrega sin dependencias de desarrollo, route:list en texto y JSON finalizó con código 0 antes y después de cachear. Se obtuvieron 492 rutas y la misma huella del inventario normalizado de 13.7.1, f582034e6531319bb7fb77317af000e0a5564cec6cd145b5e0ea55df748d3d2e. Pasaron package:discover, cachés de configuración, eventos, rutas y vistas, requisitos de plataforma y render SSR del panel. Se limpiaron las cachés del ensayo.

## Reproducción en aislamiento

1. Seguir la [preparación de 13.7.1](../patch-release-dependencies/informe.md) con la revisión bajo prueba. Usar PHP 8.4.27 y la conexión efectiva de testing verificada antes de arrancar. No heredar archivos de entorno ni cachés. Usar SQLite en memoria o un MySQL nuevo verificado por directorio, almacenamiento privado y bloqueo de salidas externas.
2. En la copia con desarrollo, ejecutar vendor/bin/phpunit --do-not-cache-result --display-skipped en ambos motores. AdminRouteCoverageTest comprueba que existe la clase, sigue pendiente el método, se conserva la protección y funciona la enumeración JSON.
3. En la copia sin desarrollo, repetir php artisan route:list y php artisan route:list --json con y sin caché. Contrastar el inventario mediante routes137.php.txt de rehearse-release-switch. Usar check-panel.cjs de fix-panel-ssr para SSR.
4. En la copia con desarrollo, copiar public/build de la referencia 13.7.1 a before173 y [check-backgrounds.cjs](check-backgrounds.cjs) a la raíz. Ejecutar node check-backgrounds.cjs con CHROME apuntando a Chrome local. Para las 92 vistas usar los HTML de prueba de 13.7.1, su manifiesto previo como before171.json y remap.cjs seguido de visual137.cjs. Comparar las imágenes emparejadas por pantalla, idioma y ancho.

La entrega archivada e1aa686b se conserva como evidencia histórica. No incluye este cambio. Generar la próxima entrega desde el commit que lo incorpore antes de ensayar infraestructura. Preproducción y promoción siguen pendientes.

## Regresión completa

- SQLite en memoria con 477 pruebas, 7978 aserciones, 476 superadas y una omitida por notas históricas sin empresa.
- MySQL 8.4.3 desechable con 477 superadas y 7998 aserciones, incluidas las notas históricas. Se cerró la instancia privada.
