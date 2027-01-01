## Decisions
Cada entrada declara fuera del render sus rutas, mensajes, selector y resolución del autor. El panel mantiene una clave por tipo, empresa activa, ficha y actor. Los hooks mantienen estado por instancia. Reutilizar la lógica comprobada en I.7 y preservar la prioridad de las fijadas.
## Risks
Distinguir la empresa activa de la ficha. Verificar los dos contratos con los mismos identificadores sintéticos y valores de autor distintos. El servidor mantiene las notas históricas sin empresa en solo lectura. No se altera la paginación por desplazamiento.
