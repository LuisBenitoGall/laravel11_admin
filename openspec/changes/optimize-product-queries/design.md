## Context
ProductResource entrega dos UserResource. Cada uno resuelve el usuario, el avatar público destacado y los teléfonos.

## Decisions
Usar las relaciones existentes de Eloquent en la consulta común. Medir SQL durante la serialización HTTP. Comparar medianas tras calentamiento en la misma copia con idénticos datos y repetir la muestra de 12.5.

## Risks
Las mediciones locales no garantizan latencia en producción. No retirar la revalidación de empresa ni reducir datos para mejorar tiempos.
