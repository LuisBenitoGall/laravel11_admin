## Context
La cuenta pertenece a la empresa activa y enlaza una ficha maestra. El formulario envía el identificador de cuenta por URL y cuerpo. Los contactos tienen empresa propia.
## Goals / Non-Goals
Evitar conversiones de una cuenta distinta de la seleccionada. Probar altas, consultas, edición, exportación, estado, relaciones y baja. Mantener el tratamiento actual de permisos .own y de los maestros.
## Decisions
Comparar identificadores antes de escribir y resolver la cuenta en el contexto de sesión. Mantener los permisos de conversión actuales. Filtrar las filas de contactos por empresa además de cuenta. Verificar los efectos del GET de edición en datos sintéticos.
## Risks / Trade-offs
El GET puede crear o restaurar una empresa. Las acciones de propietario no son equivalentes en actualización y borrado. Se documentan por decisión del responsable.
## Migration Plan
Sin migraciones. Revertir fuentes y pruebas conjuntamente si se detecta regresión. No modificar datos históricos.
