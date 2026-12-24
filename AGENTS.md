# Guía de trabajo del CRM

## Alcance y Git

- Antes de editar, confirma la raíz del repositorio, la rama y el estado de Git. Conserva los cambios ajenos.
- Para la migración a Laravel 13 y PHP 8.4 trabaja exclusivamente en `refactor_laravel13`. Esta decisión específica sustituye la convención general de ramas de `openspec/project.md` durante la migración. Mantén `main` intacta. Requiere autorización expresa para fusionar en ella o desplegar.
- Trabaja dentro de la fase autorizada. Separa correcciones previas, actualizaciones de dependencias y cambios funcionales. No introduzcas funcionalidades ni rediseños durante la migración.

## OpenSpec

1. Consulta `openspec/project.md`, `openspec/config.yaml`, `CLAUDE.md` y las especificaciones del dominio, incluidas las anidadas en `core/` y `modules/`.
2. Usa el esquema `spec-driven`. Para cada cambio relevante, define propuesta, diseño, requisitos, escenarios y tareas en `openspec/changes/<id>/`. Vincula los cambios de migración a `refactor-laravel13-php84`.
3. Antes de implementar, ejecuta `openspec validate <id> --strict`. Mantén las especificaciones vigentes hasta el archivo del cambio. Si la implementación contradice una especificación, registra la diferencia y aclara el comportamiento esperado antes de alterarlo.
4. Asocia escenarios con pruebas y resultados reproducibles. Marca tareas completadas solo con evidencia. Antes de cerrar, revisa el diff, valida el cambio y comunica fallos, pruebas omitidas y riesgos pendientes.

## Invariantes del CRM

- En todos los módulos, el acceso a datos de otra empresa exige cambiar antes de empresa activa, incluso para Super Admin. Los permisos del rol se conservan dentro de la empresa seleccionada.
- Prioriza las especificaciones OpenSpec vigentes frente a pruebas antiguas. Consulta al responsable ante discrepancias de negocio. Documenta funcionalidades incompletas sin retirarlas ni completarlas hasta revisarlas con él.

- Conserva reglas de negocio, datos, rutas, respuestas, validaciones, permisos y efectos externos. Respeta la empresa activa, las políticas, los roles, las excepciones de administración y los módulos contratados. Prueba accesos permitidos y denegados.
- Conserva el aspecto y comportamiento de React, Bootstrap y SCSS, las propiedades compartidas de Inertia, navegación, SSR, filtros, formularios y mensajes. Usa las traducciones existentes y evita textos visibles codificados directamente.
- Limita las actualizaciones al alcance acordado. Revisa manifiestos y archivos de bloqueo juntos. Evita reformatear archivos ajenos al cambio.

## Aislamiento y datos

- No operes sobre producción ni muestres secretos, datos personales o contenido de archivos de entorno. Usa datos sintéticos y servicios simulados.
- Antes de arrancar la aplicación o ejecutar pruebas con escrituras, comprueba la configuración efectiva, incluida la caché, la conexión de pruebas y la URL de Playwright. Si el aislamiento es incierto, detén esas operaciones y continúa las comprobaciones estáticas.
- Usa bases desechables para pruebas. No ejecutes reinicios, migraciones, importaciones, tareas programadas o colas contra servicios compartidos. Los comandos de ejemplo de `CLAUDE.md` no autorizan su ejecución.
- Simula correo, HTTP externo, almacenamiento y colas según el escenario. No envíes comunicaciones reales ni sincronices cuentas externas.
