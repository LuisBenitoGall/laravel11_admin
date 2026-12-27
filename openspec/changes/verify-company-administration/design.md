## Context
Account es un plan global. CompanyAccount y CompanyModule son vínculos locales. Company es una ficha compartida con clientes, proveedores y CRM. El listado de empresas depende de la pertenencia del usuario.
## Decisions
Probar con dos empresas y una tercera no vinculada, permisos ordinarios y Super Admin. Usar almacenamiento simulado y comprobar la sesión después de cada operación.
## Risks
El alta crea una sede y una cuenta. La cancelación contiene una parada de depuración. El cambio de estado puede invalidar la sesión. La baja lógica de un plan puede impedir consultar cuentas históricas.
Calificar fechas de empresa en los filtros del listado y exportación para evitar ambigüedad con las fechas del vínculo de usuario.
Preservar permisos y comportamiento del cambio de módulos sin ampliarlo. Limitar estado, baja y retirada de logo a la empresa activa. La siguiente petición protegida conserva el cierre de sesión. Bloquear el plan activo antes de crear la empresa. Cancelar sin borrar mediante actualización condicional. Consultar el nombre histórico desde la unión con accounts.
