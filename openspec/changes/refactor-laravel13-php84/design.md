## Context

La referencia es el commit `749e4636` en la rama `refactor_laravel13`. El análisis inicial detectó un error de sintaxis en `HasTranslations.php` y avisos en `LocaleTrait`, `ContentController` y `CustomerProviderController`. No hay resultados de ejecución de referencia todavía.

## Goals / Non-Goals

Preservar cada flujo observable, sus permisos, datos y presentación. Quedan fuera el rediseño, nuevas funciones, la limpieza general de código y el despliegue. Los escenarios prioritarios no limitan el alcance de preservación del resto del CRM.

## Decisions

1. Registrar el entorno de partida y las versiones efectivas. Usar PHP y Composer por ruta explícita si no están en PATH. No deducir la versión de producción a partir de Laragon.
2. Inventariar rutas, páginas, comandos, tareas y especificaciones por módulo. Incluir las carpetas anidadas y las plantillas solo como orientación. Asociar cada flujo a una prueba automatizada o comprobación manual reproducible.
3. Preparar empresas A y B con registros diferenciables, usuario con acceso a ambas, usuario restringido y administrador. Usar el mismo conjunto sintético restaurado para cada comparación. Verificar SQLite en memoria y repetir operaciones sensibles a SQL en MySQL desechable.
4. Capturar por escenario el identificador, commit, versiones, rol, empresa, idioma, datos iniciales, pasos, resultado esperado y observado, evidencia y veredicto. Comparar códigos HTTP, redirecciones, propiedades Inertia, filas afectadas y efectos simulados. Fijar reloj, navegador, ventanas y fuentes para las capturas. Documentar las máscaras de datos variables.
5. Conservar la referencia original. Si un defecto previo impide medir un flujo, reproducirlo, tratarlo en un cambio acotado y guardar una segunda referencia trazable. No aceptar una fuga de datos como comportamiento de referencia.

## Risks / Trade-offs

- Si PHPUnit hereda una conexión externa o Playwright apunta a un servidor compartido, bloquear la ejecución. Comprobar también caché, sesiones, colas, correo y destinos HTTP.
- Si se mezclan las API de Inertia, pueden cambiar historial, validaciones y estado. Revisar los 17 archivos detectados y comparar navegación cliente y SSR.
- SQLite puede ocultar diferencias de índices y consultas. Verificar importaciones repetidas, deduplicación y transacciones en MySQL aislado.
- Un cambio de dependencias transitivas puede afectar permisos o traducciones. Revisar el diff de ambos archivos de bloqueo y justificar cada actualización relevante.

## Migration Plan

| Etapa | Trabajo separado | Condición para avanzar |
| --- | --- | --- |
| 4 | Entorno y referencia en Laravel 11 | Aislamiento demostrado y resultados por flujo |
| 5 | Correcciones previas y PHP 8.4 | Sintaxis limpia, avisos tratados y paridad en Laravel 11 |
| 6 | Laravel 12 | Dependencias resueltas y pruebas de rutas, ficheros, SVG y formularios |
| 7 | Inertia | Adaptadores compatibles, cliente y SSR compilados, paridad visual |
| 8 | Laravel 13 | Revisar Tinker, PHPUnit, Sanctum, Socialite, Spatie, Collision, Breeze, Sail y Laravel Lang. Verificar CSRF, autenticación, caché y colas |
| 9 | Regresión completa | Todos los flujos inventariados evaluados y ninguna regresión pendiente |
| 10 | Preparación de entrega | Reversión ensayada en entorno desechable y riesgos documentados |

Cada etapa técnica tendrá su propio cambio OpenSpec. Antes de avanzar, comparar con la referencia y el último punto aceptado. Ante diferencias sin explicar, detener el avance y conservar la evidencia. Para revertir, reconstruir el último punto aceptado en un entorno aislado con su versión PHP, sus archivos de bloqueo y sus artefactos, restaurar los datos sintéticos y repetir las pruebas. No sobrescribir trabajo local. Si se requiere cambiar el esquema, diseñar su reversión antes de aplicarlo.

## Open Questions

Quedan por verificar la versión de PHP que reproduce mejor el comportamiento original, la disponibilidad de MySQL desechable y la combinación exacta de dependencias compatible. Registrar estas decisiones en los cambios correspondientes.
