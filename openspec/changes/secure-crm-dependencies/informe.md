# Fase 9.1 de refactor-laravel13-php84

Referencia anterior 1d42d8d4 en refactor_laravel13. Las cifras representan la auditoría de los bloqueos en esta revisión. Repetirlas antes de entregar.

| Perfil | Antes | Después |
|---|---|---|
| Composer completo | 17 avisos en 3 paquetes | 0 avisos de vulnerabilidad, 5 paquetes abandonados |
| Composer sin desarrollo | Los tres paquetes afectados están en producción | 0 avisos y 0 abandonados |
| npm completo | 35 paquetes, 3 críticos, 21 altos, 8 moderados y 3 bajos | 1 bajo |
| npm sin desarrollo | 15 paquetes, 1 crítico, 9 altos, 4 moderados y 1 bajo | 1 bajo |

El perfil npm sin desarrollo incluye dependencias declaradas que podrían quedar fuera del JavaScript distribuido. La auditoría no demuestra por sí sola el alcance en ejecución.

## Resolución

- PHP mantiene los rangos del manifiesto. Se actualizaron libphonenumber-for-php a 9.0.46, locale a 2.10.0, PhpSpreadsheet a 1.30.9 y Predis a 3.8.2. Los paquetes abandonados dragon-code/contracts, dragon-code/support y laravel-lang/native-{country,currency,locale}-names proceden de la cadena de traducciones de desarrollo de laravel-lang/locales y routes. Revisar la actualización de esa cadena por separado. El comando de auditoría completo sigue devolviendo código 1 por abandono.
- Los críticos de npm afectaban a jsPDF en el exportador y a Vite y cross-spawn en desarrollo. Se actualizaron jsPDF a 4.2.1, AutoTable a 5.0.9, i18next a 26.3.4 y Vite a 6.4.6, entre otros cambios del bloqueo. No se usó --force.
- SheetJS 0.20.3 procede del [CDN oficial](https://docs.sheetjs.com/docs/getting-started/installation/nodejs/). La instalación limpia necesita acceso a cdn.sheetjs.com o una caché con ese archivo. package-lock.json fija su integridad SHA-512. El CRM usa esta librería para escribir la exportación, mientras que la importación PHP emplea PhpSpreadsheet.
- Se fijaron dos sustituciones fuera de los rangos originales del editor, immutable 3.8.4 solo en draft-js y linkify-it 5.0.2 solo en react-draft-wysiwyg. Revisar al actualizar el editor. Probar adicionalmente enlaces, listas, deshacer y guardado de notas y contenidos en la regresión funcional.

## Riesgo abierto

[GHSA-fq5x-7292-2p5r](https://github.com/advisories/GHSA-fq5x-7292-2p5r) afecta al botón de contenido incrustado de react-draft-wysiwyg. npm no ofrece corrección. Textarea.jsx solo habilita formato, listas, enlaces e historial. La prueba comprueba la barra renderizada y la ausencia del control afectado. Esto limita la exposición observada y no garantiza que todo HTML sea seguro. No habilitar esa opción sin reevaluación. Mantener abierta la decisión de sustituir el editor o aceptar el riesgo antes de publicar.

## Evidencia y repetición

1. En un checkout aislado sin configuración de producción ejecutar composer install --no-scripts --no-plugins, composer validate --no-check-publish, composer check-platform-reqs, npm ci --ignore-scripts y npm ls --all.
2. Comparar composer audit --locked con composer audit --locked --no-dev y npm audit con npm audit --omit=dev. Revisar los informes incluso si el comando devuelve código distinto de cero.
3. Ejecutar npm run build. Con CHROME apuntando al ejecutable de Chrome, ejecutar desde la raíz `node openspec/changes/secure-crm-dependencies/smoke.cjs`. La prueba compila en memoria, bloquea solicitudes externas y comprueba PDF con tabla, escritura y lectura de una celda XLSX con tildes y edición de HTML con formato. Prueba las API de exportación y el componente de edición. Queda por probar la descarga desde las pantallas completas.
4. En la copia aislada con servicios externos bloqueados, PHP 8.4 y Laravel 13.49, PHPUnit completó 141 pruebas y 705 aserciones por motor en SQLite en memoria y MySQL exclusivo de pruebas. MySQL se detuvo al terminar. Cliente y SSR compilaron. Renderizado SSR HTTP 200. Chrome completó acceso, panel, contactos, documentos, listas, productos (un reintento), usuarios y salida. Invitado redirigido con 302. Sin errores de página registrados.
5. Para revertir en una copia separada, reconstruir el commit de referencia con sus dos bloqueos y manifiestos. Esa referencia recupera los avisos previos. No desplegarla automáticamente.
