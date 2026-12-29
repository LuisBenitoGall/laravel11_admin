# Construcción y reversión controladas

Guía para un ensayo futuro autorizado. No ejecutar sobre producción. Revisar también el [procedimiento de preproducción](../prepare-crm-staging/preproduccion.md). Para esta candidata sustituir el inventario histórico de 487 rutas por las [488 de 12.1](../define-crm-acceptance/rutas.tsv). La exclusión del selector POST descrita en informes antiguos se retiró en 12.2.

## Identidad y controles

| Archivo | SHA-256 de la candidata |
| --- | --- |
| composer.lock | 6F653305171455B56A3391B91B56B27A71CCE63FF850D0613C5F4A710BD7C309 |
| package-lock.json | 8D26B1FD619F80AF392430273413781A00D69F5AA32781CF9EB39967D81841AB |

Manifiestos y bloqueos sin cambios desde ed09c938. Entorno de referencia PHP 8.4.27, Node 26.13.0, npm 11.20.0 en 9.5.5, React 18.3.1, Bootstrap 5.3.3, Vite 6.4.6 y MySQL 8.4.3. En 12.6 Composer validó el manifiesto y los requisitos de plataforma del bloqueo sin desarrollo, sin red, complementos ni scripts. Aviso por la restricción abierta de plesk/ext-laravel-integration. No se repitieron auditorías remotas ni instalación limpia. El resultado local no valida extensiones del servidor web.

1. Registrar el identificador real de la entrega anterior y conservarla íntegra con su PHP, configuración privada, código, dependencias, activos y procesos. Verificar restauración de una copia de datos y ficheros en aislamiento. Fijar objetivos de recuperación y umbrales de rendimiento antes de la prueba.
2. En un directorio nuevo construir la revisión exacta con las órdenes de la sección 2 del procedimiento enlazado. Verificar bloqueos antes y después, instalación sin actualización, herramientas npm de construcción, origen e integridad de SheetJS 0.20.3, auditorías y decisión sobre react-draft-wysiwyg 1.15.0. No reutilizar vendor ni activos. Verificar dependencias de ejecución de SSR.
3. Validar configuración efectiva y destino de datos antes de arrancar la aplicación. Mantener proveedores simulados, colas, discos, sesiones y cachés privados. Regenerar cachés por entrega, contrastar rutas y explicar diferencias sin dependencias de desarrollo. Comprobar el POST del selector con middleware activo, salud, login, cambio y revocación, roles, aislamiento, documentos, formularios, SSR y trabajos. Sin migraciones automáticas.
4. Si todo lo anterior está aceptado, ensayar conmutación atómica con escrituras y trabajadores pausados. Registrar tiempos, trabajos reservados y pendientes. Reiniciar PHP, SSR y consumidores del ensayo con la misma revisión. Verificar que se sirven los activos previstos y repetir los controles.

## Cuándo interrumpir y cómo volver

Ante exposición entre empresas, autenticación incorrecta, pérdida o duplicación de datos, tráfico externo, incoherencia de activos, trabajos críticos fallidos o desviación sin explicar, parar el ensayo. Mantener la pausa de escrituras, detener procesos de la candidata y preservar evidencia sin datos sensibles.

- Si no hubo escrituras, volver al destino anterior verificado y reiniciar sus procesos y cachés propios.
- Si hubo escrituras, comprobar antes la compatibilidad de vínculos locales, bajas, traducciones JSON, archivos y cargas de trabajos con el código anterior. Conciliar identificadores y efectos ya ejecutados. Si hay dudas, mantener la pausa y elevar la decisión de recuperación. No restaurar la base, repetir trabajos ni revertir migraciones automáticamente.
- Tras volver, verificar acceso, empresa activa, permisos, integridad de filas y archivos, documentos, SSR y ausencia de duplicados. Registrar tiempo real, diferencias y aprobación del responsable antes de reanudar. Un retorno de código no deshace efectos externos.

El ensayo histórico arrancó Laravel 11.48.0 estabilizado con SQLite en memoria y PHP 8.4.27. Pasaron 10 pruebas con 49 aserciones de contexto y galería. No ensayó la conmutación de infraestructura, la recuperación de una copia del servidor ni la lectura de todas las escrituras posteriores. No se verificó un tiempo de recuperación operativo.
