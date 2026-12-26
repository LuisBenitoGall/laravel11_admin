## Context
Los usuarios son un maestro compartido. Las notas tienen empresa propietaria o proceden de datos históricos sin empresa. El formulario compartido también gestiona teléfonos y correos de empresas.
## Goals / Non-Goals
Verificar persistencia, normalización, selección de principales y límites de las notas. No redefinir permisos ni completar phones.edit.
## Decisions
Conservar el acceso actual a teléfonos, direcciones y correos por decisión del responsable. Contrastar el ámbito global del usuario y el empresarial de las notas. Las notas históricas permanecen visibles y de solo lectura.
## Risks / Trade-offs
Un registro compartido no garantiza autorización empresarial en los demás formularios. Documentar diferencias sin ampliar derechos.
## Migration Plan
Usar solo motores desechables y comunicaciones simuladas. Sin cambios de esquema ni despliegue.
