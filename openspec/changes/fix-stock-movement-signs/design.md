## Context
El formulario usa s, r, x, y. El modelo y el esquema admiten +, - y T. El signo no se modifica en edición.

## Decisions
Centralizar el mapa s → +, r → -, x → T y reutilizar las traducciones del formulario. Solo los tres códigos se admiten por POST. Deshabilitar y sin asignarle equivalencia. Dar prioridad a signos y códigos exactos al filtrar para evitar ambigüedades con fragmentos de etiqueta. Comparar etiquetas en el idioma activo sin distinguir mayúsculas. Compartir la consulta actual de listado y exportación.

## Risks
Las lecturas de exportación ya no reutilizan resultados anteriores. El signo de devolución requiere una decisión de esquema posterior. No reinterpretar valores históricos fuera del catálogo conocido.
