## Context
La referencia funcional es 749e4636. El commit 7ce421ed añade la planificación.

## Goals / Non-Goals
Registrar resultados y lagunas. No corregir defectos ni sustituir datos reales por copias de producción.

## Decisions
Usar una copia temporal sin .env ni caché de configuración, SQLite en memoria y servicios locales simulados. Comparar por separado las pruebas originales y las nuevas. Recoger rutas y páginas desde los archivos versionados.

## Risks / Trade-offs
SQLite no garantiza paridad con MySQL. Un fallo de preparación no equivale a un fallo funcional. Playwright requiere un servidor aislado.

## Migration Plan
Verificar aislamiento, medir, clasificar fallos y conservar evidencias. Descartar el entorno temporal al terminar. Las pruebas nuevas pueden retirarse sin afectar a la aplicación.
