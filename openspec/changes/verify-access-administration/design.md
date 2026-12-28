## Context
Los roles locales usan el prefijo del identificador de empresa. Los permisos, funcionalidades y módulos forman catálogos globales.
## Decisions
Comprobar el destino antes de leer o escribir y aislar los JSON generados en almacenamiento temporal. Cubrir cambios individuales y en lote.
## Risks
Las asignaciones globales afectan a varias empresas. Distinguir las rutas incompletas de los fallos de regresión.
