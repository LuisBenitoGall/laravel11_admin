## Decisions
Solicitar un resultado estricto solo al exportar. Priorizar rows y aceptar data, colecciones directas y claves conocidas. No adivinar las filas a partir de arrays arbitrarios. Conservar la compatibilidad de las llamadas internas. Comprobar el resultado antes de cargar los generadores y usar el aviso nativo existente sin detalles internos.
## Risks
Las claves del servidor pueden diferir de entityName. Contrastar los 33 consumidores y probar respuestas válidas, inválidas y recuperación para ambos formatos con datos sintéticos.
