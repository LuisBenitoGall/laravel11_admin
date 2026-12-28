## Context
El panel requiere settings. El hook useInfo consulta /api/admin/content/{code} con sesión. El archivo storage/json/contents.json está versionado y no debe cambiar durante las pruebas.
## Decisions
Redirigir storage_path a un disco simulado antes de operar, simular comunicaciones y comprobar la caché tras las mutaciones. Mantener el contrato de propiedades de Inertia y filtros.
## Risks
Las columnas JSON pueden contener cadenas serializadas. El índice único de slug sigue vigente tras la baja lógica. El archivo y la base de datos no comparten transacción.
