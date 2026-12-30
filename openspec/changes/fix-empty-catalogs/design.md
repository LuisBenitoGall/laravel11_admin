## Decisions
Normalizar a null los identificadores bancarios vacíos. Conservar la prioridad SWIFT, LEI y slug. Preparar las identidades antes de insertar, sin depender del comportamiento de upsert entre motores. Comprobar el catálogo dentro de la transacción y evitar escrituras parciales.
## Risks
Las claves únicas secundarias pueden agrupar entidades distintas. Contrastar las identidades completas de los JSON versionados en ambos motores. Mantener el acceso existente y no ejecutar la importación sobre servicios compartidos.

En ausencia de filas visibles, reservar las identidades históricas y los slugs únicos de divisas eliminadas. Para bancos comparar SWIFT, LEI o slug en ausencia de ambos. Para divisas conservar el orden de primera aparición de cada código y sus últimos datos válidos. Si un slug está reservado usar sufijo de código y desambiguar colisiones adicionales. Por decisión del responsable se excluye la edición manual.
