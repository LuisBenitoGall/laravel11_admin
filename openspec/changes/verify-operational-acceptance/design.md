## Context
Se separan 414 rutas operativas y 74 limitaciones.

## Decisions
Cruzar método, plantilla y prueba con 12.1. Observar estados, errores y operaciones SQL sin parámetros en copias desechables. Comprobar persistencia mediante aserciones de las pruebas.

## Risks
Las operaciones SQL no demuestran persistencia tras rollback. Una referencia de código no demuestra visibilidad. Separar las pruebas visuales.
