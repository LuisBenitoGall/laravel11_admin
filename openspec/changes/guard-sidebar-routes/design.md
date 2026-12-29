## Context
Sidebar genera enlaces slug.index y ya descarta grupos vacíos conforme a core/layout.
## Decisions
Consultar route().has en el catálogo Ziggy de la página después de comprobar el estado y antes de ordenar. No mantener una lista de excepciones.
## Risks
Un nombre presente no garantiza un controlador operativo. Comparar con los enlaces de la prueba de 13.6 y simular también una ruta registrada que desaparece del catálogo.
