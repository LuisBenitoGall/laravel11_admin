## Why
La auditoría de la fase 10 detectó que users.destroy elimina contactos de otras empresas y el usuario compartido. La fase 11.1 de refactor-laravel13-php84 separa la baja de un miembro y la gestión de contactos.
## What Changes
- Comprobar pertenencia y proteger la cuenta propia y Super Admin.
- Distinguir miembros compartidos y exclusivos. Actualizar listado y exportación tras la baja.
- Usar el identificador de contacto CRM en su listado de acuerdo con users-table-context-aware-delete.
## Impact
Usuarios y contactos CRM dentro de laravel11_admin. Sin migraciones, cambios en permisos de ruta ni despliegue.
