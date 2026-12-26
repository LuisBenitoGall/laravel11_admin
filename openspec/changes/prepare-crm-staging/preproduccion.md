# Ensayo de preproducción · Laravel 13 y PHP 8.4

**Estado** — preparado para revisión. No ejecutado en infraestructura compartida. Requiere autorización del responsable del entorno. Esta guía no autoriza la publicación en producción.

## 1. Condiciones de entrada

- [ ] Registrar responsable, ventana, URL de ensayo, identificador del artefacto, referencia anterior, procedimiento de conmutación y tiempo máximo de recuperación acordado. Verificar que la candidata es la revisada en el [informe](informe.md). Si cambia, repetir los controles afectados.
- [ ] Confirmar separación de base, credenciales, caché y prefijos, sesiones, colas, discos, dominio de cookies, almacenamiento y claves OAuth respecto de producción. Revisar la configuración efectiva sin imprimir secretos. Abortar ante una conexión ambigua.
- [ ] Disponer de datos sintéticos representativos, dos empresas, permisos diferenciados, administrador ordinario y Super Admin. Confirmar copia restaurable de los datos de ensayo y disponibilidad de la entrega anterior con sus dependencias, activos y configuración.
- [ ] Desactivar programación y consumidores reales. Usar transporte de correo de prueba, proveedores simulados, almacenamiento exclusivo y bloqueo de salida no autorizada. Mantener el ensayo privado.
- [ ] Registrar versiones de PHP CLI y web, extensiones, Node, npm, Composer y motor SQL. Revisar permisos de escritura en storage y bootstrap/cache. No compartir cachés de configuración entre entregas.

## 2. Construcción reproducible

En un directorio de entrega nuevo a partir del commit verificado, con acceso a los registros y al archivo de SheetJS 0.20.3 fijado en package-lock.json. No copiar vendor ni compilaciones anteriores. No ejecutar actualizaciones de dependencias.

```sh
composer validate --no-check-publish
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader --no-scripts
composer check-platform-reqs --no-dev
composer audit --locked --no-dev
npm ci
npm audit --omit=dev
npm run build
```

Instalar las herramientas de construcción de desarrollo de npm. Si el entorno las omite, usar `npm ci --include=dev`. El aviso bajo del editor puede interrumpir una canalización. Detenerla para revisar el resultado y registrar la decisión del responsable, sin ignorar códigos de salida. Comprobar integridad y ausencia de cambios en ambos bloqueos. Verificar public/build/manifest.json, sus archivos, bootstrap/ssr/ssr.js y las dependencias externas que necesita Node al arrancar SSR.

Solo tras confirmar la configuración de ensayo y los permisos del directorio nuevo, ejecutar en él:

```sh
php artisan package:discover
php artisan config:cache
php artisan event:cache
php artisan route:cache
php artisan view:cache
php artisan route:list
```

Revisar el inventario frente a las 487 rutas de la copia con desarrollo. Identificar las diferencias debidas a proveedores ausentes en instalación sin desarrollo. Verificar compatibilidad del esquema con ambas entregas. No aplicar migraciones automáticamente. No ejecutar PHPUnit con RefreshDatabase contra preproducción.

## 3. Pruebas y parada

Probar primero por una URL privada de la candidata. Anotar por caso usuario sintético, empresa, resultado, duración y referencia de evidencia sin datos sensibles.

| Comprobación | Criterio de aceptación |
|---|---|
| Salud y activos | /up correcto, recursos cargados, revisar logotipo, bandera, fondo de modal y cuatro fondos de barra lateral. Sin errores de ejecución |
| Acceso y autorización | Inicio y salida, verificación pendiente y caducada, CSRF válido e inválido, cinco fallos y desbloqueo. Permisos con acceso permitido y denegado |
| Empresa activa | Cambio explícito, cierre al perder vínculo, denegación de consultas y escrituras ajenas incluso para Super Admin. Incluir edición y borrado de centros de coste |
| CRM y catálogo | Altas y edición, tablas, filtros, contactos, importación y exportación, clientes, proveedores, productos, oportunidades y leads. Validar integridad en MySQL |
| Documentos y editor | Carga, selección, vista previa, descarga autorizada y aislamiento. Validar enlaces, listas, deshacer y guardado. No habilitar el control de incrustación afectado |
| Marketing, formularios y agenda | Verificar consentimiento, repeticiones, errores y reversión con dobles de prueba. Google solo para propietario o editor. Ningún envío real |
| Inertia y SSR | Comprobar HTML del panel, hidratación, historial, idiomas, navegación móvil y escritorio. Registrar recortes heredados y nuevas diferencias |
| Trabajos y rendimiento | Cola exclusiva, reintentos controlados sin duplicados. Medir errores, consultas, mediana y percentil 95 con igual volumen y carga que la referencia. Acordar umbrales antes del ensayo |

Ante fuga entre empresas, pérdida o duplicación de datos, comunicaciones reales, fallo de autenticación, permisos, activos o trabajos críticos, parar el ensayo. No promover mientras queden fallos sin resolver o riesgos sin evaluación.

## 4. Conmutación y reversión

1. Registrar el destino anterior, hora y estado de los procesos. Coordinar pausa de escrituras y trabajadores de ensayo. Cambiar atómicamente el destino del sitio y de los procesos a la nueva entrega mediante el mecanismo autorizado de la plataforma.
2. Recargar PHP y reiniciar SSR y los consumidores de prueba previstos. Repetir los controles críticos. Verificar errores y tiempos en los registros de ensayo.
3. Ensayar también la vuelta. Detener los procesos de la candidata, recuperar el destino anterior con su PHP, configuración, dependencias y activos originales. Reiniciar los procesos anteriores. No restaurar la base automáticamente ni repetir trabajos a ciegas.
4. Verificar salud, acceso, aislamiento, persistencia de documentos, integridad de escrituras y ausencia de trabajos duplicados. Registrar el tiempo de recuperación y compararlo con el objetivo. Si hay daño de datos, mantener la pausa y solicitar decisión de recuperación.
5. Conservar acta con resultados, excepciones, responsables y decisión. La promoción a producción requiere una autorización independiente.
