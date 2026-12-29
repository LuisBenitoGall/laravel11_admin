# 13.6.2 · Integridad de la navegación de Marketing

Rama refactor_laravel13, base b8cd5b31. La diferencia respecto a 9c72650f corresponde al acta anterior. Se cotejaron 900 archivos de aplicación, recursos, rutas, configuración, idiomas y bloqueos con la copia privada de 13.6.1 normalizando finales de línea. No se modificaron el CRM, las dependencias, Laragon ni la configuración de entrega.

## Hallazgo reproducido

En Windows con PHP 8.4.27, php -S en loopback y una respuesta de 255.751 bytes de texto repetido sin Laravel, Inertia, React ni base de datos, Node recibió siete respuestas completas y tres ECONNRESET en diez peticiones alternando con y sin Content-Length. Sin longitud explícita se cortaron dos a 195.840 bytes. Con longitud explícita se cortó una a 195.584. Añadir la cabecera no resolvió el problema.

Al instrumentar el recorrido real, Laravel añadió al HTML dos cabeceras temporales de diagnóstico con la longitud y el SHA-256 del cuerpo. Playwright comparó cada respuesta antes de considerar válido el recorrido. Pasaron los primeros cuatro documentos. Al volver de campañas al panel se recibieron 193.024 de 255.202 bytes, faltaron 62.178 y no coincidió la huella. Se registraron reinicios de conexión, TypeError en la inicialización de Inertia y tiempo agotado. El fallo de transporte es reproducible sin la aplicación. La prueba no identifica el componente interno de Windows o PHP responsable ni demuestra que todos los tiempos agotados anteriores tuvieran la misma causa.

## Corrección del entorno de regresión

Para este recorrido se sustituye el servidor integrado por PHP-CGI de la misma instalación y un intermediario local de prueba que espera el fin de cada proceso antes de devolver el cuerpo sin comprimir. Se mantienen los estados, cabeceras de sesión, validaciones y respuestas de Laravel. Se comprueba cada huella y se exige el recorrido completo sin errores de página. Los recursos compilados se sirven desde la copia y el tráfico externo se bloquea. No se simulan las respuestas de negocio de Marketing.

### Repetición

1. Usar una copia privada reconstruida de laravel11_admin con dependencias de desarrollo y cliente compilado, dentro de storage/framework/crm-check-41, sin archivos .env ni cachés de configuración y rutas. Se requiere PHP 8.4 de Laragon con php-cgi.exe, PowerShell 7, Chrome y Playwright del proyecto.
2. En la raíz de la copia colocar los archivos de [ensayo](ensayo/) conservando sus nombres y retirando el sufijo .txt de los dos archivos PHP. Ejecutar `pwsh -NoProfile -File ./run.ps1` desde esa raíz. Cada ejecución crea una sesión, clave, usuario sintético y SQLite nuevos. No reutilizar los datos ni versionar los logs, HTML o credenciales generados.
3. Para el control mínimo del servidor anterior, en la misma copia usar BYTES=255751 en el entorno de PHP y servir únicamente la respuesta sintética de [sample162.php.txt](control/sample162.php.txt) mediante php -S 127.0.0.1:18765 con ese archivo como router, desde una raíz pública vacía. Ejecutar `node probe162.cjs` en la copia y detener el servidor temporal. Los tamaños y la frecuencia de cortes pueden variar.

## Resultado y decisión

[Tres rondas independientes](resultados.txt) con 29 controles por ronda y las 18 respuestas HTML íntegras. La primera instrumentó el recorrido anterior y las dos siguientes utilizaron el ejecutor guardado, que exige exactamente seis documentos. Cero excepciones de página. Se bloquearon 24 solicitudes externas por ronda. Se comprobaron acceso, recarga, atrás y adelante, aislamiento A/B, CSRF, denegación de edición, cambio autorizado y revocación seguida de 401. Verificado el cierre de 18764 y 18765.

Queda resuelta la incidencia reproducida en el entorno de regresión mediante el cambio de transporte del ensayo. El servidor integrado sigue siendo inadecuado para certificar este recorrido. No se requiere modificar la lógica de Marketing ni imponer compresión a la aplicación. La infraestructura de entrega sigue pendiente de verificación independiente. El tiempo del ejecutor CGI, que inicia un proceso por solicitud, no sirve de referencia de rendimiento para 13.6.3. Esta fase no sustituye la regresión integral ni autoriza despliegue.
