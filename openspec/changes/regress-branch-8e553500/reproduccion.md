# Cómo contrastar la evidencia de 8e553500

Usar una copia privada nueva bajo storage/framework/crm-check-41 en laravel11_admin con los archivos del commit y sin archivos de entorno, public/hot, cachés iniciales ni enlaces a datos compartidos. Conservar este expediente fuera de la copia. La variable $qa identifica la ruta de la copia y $dir la de este expediente. No usar la raíz de desarrollo como destino de los ensayos.

## Reconstrucción

Con PHP 8.4 y cachés locales, validar Composer e instalar primero con --no-dev y después con desarrollo, siempre con --no-plugins --no-scripts --prefer-dist --optimize-autoloader. Comprobar la plataforma en ambos pasos. Ejecutar npm ci --offline --ignore-scripts --include=dev --no-audit --no-fund, npm ls --all y npm run build. Contrastar los avisos con composer audit --locked y npm audit --package-lock-only, con y sin desarrollo. Las fuentes de avisos pueden cambiar.

## Servidor

- Entorno testing, APP_URL y PLAYWRIGHT_BASE_URL en http://127.0.0.1:18764, clave temporal, correo, sesión y caché array, cola sync, disco local. Deshabilitar SSR salvo ensayo específico. Usar el bloqueo de protocolos de [13.6.2](../verify-marketing-navigation/ensayo/block.php.txt) y desactivar curl_exec, curl_multi_exec, fsockopen, pfsockopen, stream_socket_client y mail. Descartar sobreescrituras de conexión, caché y rutas de aplicación.
- Con SQLite en memoria, [inventario de rutas](../rehearse-release-switch/routes137.php.txt) antes, durante y después de las cachés. El resultado final se llama after137.json. Validar el código de salida y la existencia del archivo.
- Ejecutar vendor/bin/phpunit --do-not-cache-result --display-skipped --bootstrap observador.php con [el observador de 12.3](../verify-operational-acceptance/observador.php.txt) en la raíz privada. Conservar el registro de SQLite como requests1203s.tsv y el de MySQL como requests1203.tsv. Reiniciar los registros entre ejecuciones. MySQL debe ser una instancia desechable local con directorio nuevo y exclusivo verificado mediante @@datadir, sin mysqlx y sin configuración externa. Cerrar siempre al terminar.
- Desde la raíz de laravel11_admin con los archivos de aplicación de 8e553500, regenerar el análisis y comprobar las tablas mediante los comandos siguientes. Los scripts solo escriben evidencias dentro de este cambio. El analizador usa el parser de PHP de la copia y el de Babel. El inventario de áreas añade las cuatro rutas de exportación siguiendo el área de su listado.

~~~powershell
node "$dir/audit.cjs" $php $qa $qa
node "$dir/contraste.cjs" "$qa/requests1203s.tsv" "$qa/requests1203.tsv"
node "$dir/verificar.cjs" $qa
node "$dir/mediciones.cjs" $qa
~~~

## Navegador

- Con CRM_BROWSER=chrome ejecutar con Node los puntos de entrada schedule-selection, company-notes, user-notes, company-note-actions y user-note-actions de tests/Browser, extensión mjs. Usan datos sintéticos.
- Repetir [el recorrido de sesión de 13.6.2](../verify-marketing-navigation/ensayo/run.ps1). Copiar sus archivos cjs y las plantillas PHP sin la extensión txt a la raíz privada. Requiere puerto 18764 libre y cierre comprobado antes del siguiente recorrido.
- Para [13.6.4](../accept-forms-exports/run.ps1), copiar los dos cjs y router164.php.txt como router164.php a la raíz privada. Aplicar allí git apply --no-index --unidiff-zero --check y después git apply --no-index --unidiff-zero con [el parche del ensayo](walk164.patch) sobre walk164.cjs. Ejecutar la preparación y el recorrido hasta la comprobación de cierre del puerto de run.ps1. Sustituir solo las aserciones finales antiguas por node "$dir/exportaciones.cjs". El verificador conserva las nueve combinaciones de formulario y todas las cantidades esperadas con datos. Los 18 listados vacíos requieren aviso y ninguna descarga. Se comprueba también el total de descargas. El comparador conserva la salida 1 cuando difiere el conteo HTTP aun si coinciden los resultados funcionales. El número de respuestas de Funcionalidades depende del tiempo que permanezca montada la pestaña.
- Los ensayos auxiliares de 13.6.1 sobre Brevo, generación de páginas de aceptación y rendimiento reutilizan utilidades locales de esa fase. No forman parte de la suite versionada. Para reproducir las mediciones se necesitan los dos registros perf1.tsv y perf2.tsv de la copia con pantalla, cantidad, iteración, consultas, ms y firma. El [recorrido visual](../rehearse-release-switch/visual137.cjs) necesita las 46 páginas sintéticas. No incorporar HTML de sesión, bases, cookies, claves, trazas ni datos privados a Git.
