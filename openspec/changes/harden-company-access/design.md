## Context
Los dos selectores visibles usan POST. La ficha compartida sincroniza datos de la cuenta y las categorías admitían referencias no comprobadas.

## Decisions
Conservar el middleware de la ruta GET. Cargar titular y empresa de la cuenta con bloqueo y reutilizar CrmAccountPolicy. Restringir los tipos de destino sin instanciar clases proporcionadas por la petición. Comprobar el lote antes de aplicar el subconjunto de categorías válidas.

## Risks
Distinguir el maestro global de la autorización para vincularlo. Las referencias históricas no se depuran. La ruta inicial companies.select-form sigue fuera del cambio.
