## Context
Los vínculos polimórficos guardan tipo e identificador sin clave externa al destino. Las pantallas envían Company para sectors y User para users. La tabla de vínculos y las categorías se filtran por la empresa activa.

## Decisions
Conservar tipos abiertos y permisos actuales de list, assign y unassign. Probar con identificadores sintéticos sin leer los datos de las entidades destino. Separar la mezcla de destinos de la selección parcial de categorías válidas.

## Risks
Pueden persistir vínculos sin destino real. El rechazo íntegro de lotes queda pendiente de definir tipos admitidos, existencia y autorización por entidad. Las pruebas describen el comportamiento actual y deberán revisarse al aprobar ese cambio.
