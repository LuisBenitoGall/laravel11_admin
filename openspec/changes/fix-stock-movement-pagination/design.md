## Decisions
El controlador devuelve queryParams con los filtros y la ordenación aplicada. Reenviar esa consulta actualizando página y tamaño, con preserveState. Omitir los valores supletorios del hook para ordenación porque su ascendente inicial contradice el DESC del servidor.
## Risks
Cambiar de orden al paginar puede repetir filas. Comprobar extremos, orden explícito e implícito, tamaño y filtros con datos sintéticos.
