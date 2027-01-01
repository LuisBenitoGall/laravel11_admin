## Decisions
El controlador obtiene la empresa de CompanyContext y el modo de la ruta. El servicio devuelve un Builder sin ejecutar. El controlador mantiene paginación, exportación y recursos.
## Risks
Las relaciones múltiples pueden duplicar filas o mezclar empresas. Comparar todas las páginas y exportación con datos sintéticos en SQLite y MySQL antes y después. Para revertir, recuperar controlador y retirar servicio conjuntamente.