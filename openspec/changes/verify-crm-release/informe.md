# Verificación local de la candidata

Rama refactor_laravel13. PHP 8.4.27, React 18.3.1 y Bootstrap 5.3.3. Sin publicación ni acceso a datos reales.

| Copia | Laravel | Inertia | Pruebas por motor | Aserciones por motor |
|---|---|---|---:|---:|
| . | 11.48.0 | 1 | 140 | 666 |
| v12 | 12.78.0 | 1 | 140 | 666 |
| vinertia | 12.78.0 | 2 | 140 | 692 |
| v13 | 13.49.0 | 2 | 141 | 705 |

SQLite en memoria y MySQL 8.4.3 exclusivo de pruebas. En tests.txt se indican copia, motor, pruebas, aserciones, errores, fallos, omitidas y segundos. Una ejecución por combinación no permite concluir paridad de rendimiento. PHPUnit final 12.5.37, inertia-laravel 2.0.28 y @inertiajs/react 2.3.29.

## Rutas y compilación

Laravel 12 mantuvo los 486 contratos. En Laravel 13, antes y después de route:cache, se compararon método, URL y nombre frente a crm-regression-baseline/routes.tsv normalizando nombres automáticos y las dos excepciones aprobadas. Cero diferencias restantes. El destino interno de /up cambia al control de salud del framework. RouteContractsTest pasó en ambos modos.

- POST conserva companies.select. GET usa companies.select-form. Se actualizó la redirección interna al formulario.
- DELETE de users conserva users.signature.delete. DELETE de user-companies usa user-companies.signature.delete.
- La excepción CSRF existente se conserva. La generación de caché no garantiza que existan todos los controladores y métodos.

Composer validate y check-platform-reqs correctos. Los dos bloqueos locales coinciden con la copia ensayada. Compilaciones de cliente y SSR correctas. Renderizado SSR de prueba HTTP 200. Falta validar la hidratación real en navegador y el historial completo.

## Muestra visual

Comparación de screens con la copia estabilizada de Laravel 11. Coincidencia exacta en acceso móvil y escritorio, documentos, listas de marketing y productos. Diferencias en panel (93 256 píxeles), contactos (6 643, zona superior izquierda) y usuarios (59). Repetir con tiempos, contenidos y fuentes estabilizados antes de aceptar la paridad. Se observaron esperas agotadas y reintentos en el servidor PHP local. Se comprobó el cierre de sesión y la redirección de invitados. No hay cobertura completa por módulo, idioma, permiso o dispositivo.

## Pendientes antes de publicar

- Revisar composer audit para giggsey/libphonenumber-for-php, phpoffice/phpspreadsheet y predis/predis. npm audit señaló 35 paquetes (3 críticos, 21 altos, 8 moderados, 3 bajos). Priorizar cross-spawn, jspdf y vite. Separar herramientas de desarrollo de dependencias distribuidas, evaluar exposición y repetir pruebas tras cada actualización. No aplicar correcciones forzadas.
- Revisar cinco paquetes abandonados y las advertencias PSR-4 de CrmContactMessageController y CrmAccountPolicy. Revisar siete referencias CSS sin resolver en compilación.
- Incidencias previas conservadas por decisión funcional. Falta MarketingController para marketing.index, lo que impide route:list. No se encontró select en CompanyController para el formulario GET. Revisar con el responsable antes de implementar.
- Completar tareas abiertas de refactor-laravel13-php84 y enforce-active-company, incluidas integraciones simuladas, aislamiento por dominio, trabajos y reintentos, consultas y tiempos. Mantener el cambio abierto.

## Entrega y reversión

1. Revisar el conjunto completo de cambios antes del commit. Las bajas del índice de vendor, bootstrap/ssr y public/build deben acompañarse de ambos bloqueos y del proceso de compilación. Evitar actualizar en sitio un árbol que aún tenga esos directorios versionados.
2. En un directorio de entrega nuevo verificar PHP 8.4 tanto en CLI como en el servidor web, extensiones, Node compatible y configuración protegida. Conservar la entrega anterior completa y una copia restaurable de los datos. Mantener almacenamiento persistente separado.
3. Ejecutar `composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-scripts`, `composer check-platform-reqs --no-dev`, `npm ci` con herramientas de desarrollo y `npm run build`. Comprobar manifiestos y activos. Con la configuración del entorno de ensayo revisada ejecutar `php artisan package:discover` y `php artisan route:cache`. Verificar acceso, /up, autenticación, permisos, empresa, documentos y SSR en preproducción. No automatizar migraciones.
4. Solo con autorización de publicación y pruebas aceptadas, coordinar parada de procesos, cambio atómico de entrega y reinicio de workers y SSR. Verificar errores y tiempos. Ante fallos de acceso, aislamiento, activos o trabajos, detener procesos de la candidata y volver a la entrega anterior con su PHP, configuración, dependencias y compilaciones. Reiniciar y repetir controles. No restaurar datos automáticamente.
5. Ensayo local realizado tras probar Laravel 13. Se volvió a arrancar la copia estabilizada de Laravel 11.48.0 con PHP 8.4.27 y SQLite en memoria. DocumentCompanyContextTest, DocumentGalleryTest y CompanyContextTest pasaron (10 pruebas, 49 aserciones). Queda pendiente ensayar el cambio atómico en la infraestructura de preproducción.
