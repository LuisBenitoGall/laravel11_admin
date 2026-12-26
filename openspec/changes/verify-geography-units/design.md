## Context
Los cuatro catálogos son globales. Países, provincias y localidades requieren settings. Las unidades solo exigen los permisos de ruta dentro del panel autenticado.
## Decisions
Probar los flujos con dos empresas sintéticas y administrador sin privilegios especiales. Verificar los padres por separado y comprobar los efectos de las bajas lógicas.
## Risks
Las exportaciones conservan resultados cinco minutos. Para reproducir errores de alcance se deben consultar dos padres distintos en una misma prueba y con idénticos filtros. Verificar SQLite y MySQL aislados.
Mantener la generación del slug desde el nombre y comprobar que el guardado de localidad conserva la provincia.
Validar el slug con Str::slug antes de guardar. La restricción única de countries.slug incluye los eliminados. Provincias y localidades se comparan sin eliminados dentro del padre original en edición. Validar existencia del padre sin exigir estado activo al crear. La edición de unidades distingue ausencia del campo y valor vacío.
