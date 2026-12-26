## Context
El maestro de usuarios es global. Las relaciones con empresas y contactos CRM tienen ámbito propio. Las columnas pertenecen al usuario y los favoritos al usuario y empresa.
## Decisions
Probar con dos empresas sintéticas y usuarios de distintos ámbitos. Verificar efectos secundarios de cada petición y ausencia de escrituras denegadas. Simular almacenamiento, correo, notificaciones y colas. Bloquear HTTP saliente.
## Risks
Cambiar credenciales, estado o borrar un usuario puede afectar a varias empresas. El borrado de favoritos usa GET. Los nombres de imagen actuales se basan en el segundo de subida.
Mantener users.edit en contraseña, firma y estado. Autorizar contraseña antes de validar. Verificar pertenencia vigente mediante la relación companies. Conservar galería global y documentar sin cambios el riesgo de baja global de usuarios compartidos.
Usar empresa de sesión en la vista rápida para el contacto y las categorías sin filtrar las empresas vinculadas. Generar identificadores únicos en nuevas imágenes. Mantener el acceso a nombres antiguos.
