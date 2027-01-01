## Decisions
1. I.7.1. Lectura, búsqueda, paginación y orden en CompanyNotes.
2. I.7.2. Lectura equivalente en UserNotes. Verificar aparte las notas históricas sin empresa en MySQL.
3. I.7.3. Acciones y presentación de notas de empresa, incluidos recordatorios, relevancia, fijación, edición, archivo y baja.
4. I.7.4. Acciones y presentación de notas de usuario, con comprobación de solo lectura y regresión conjunta.

La consolidación de código compartido corresponde a 14.1.J. Los widgets del panel quedan fuera de esta extracción.
## Risks
Distinguir la empresa activa de la empresa de la ficha. Contrastar autorización en servidor y comportamiento en React con datos sintéticos. Preservar el desplazamiento del contenedor, el filtro y la prioridad de las fijadas.
Correcciones autorizadas solo en React. Usar una clave por sesión y ficha para reiniciar el componente local. Cancelar solicitudes anteriores, conservar la primera posición por ID y observar el final sin reinstalar el observador en cada transición de carga. El servidor mantiene paginación por desplazamiento y no añade desempate.
