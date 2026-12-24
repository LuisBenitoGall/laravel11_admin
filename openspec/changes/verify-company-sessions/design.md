## Context
Fase 9.3.2 de refactor-laravel13-php84 sobre 2ce8f69f. La selección por GET y POST comprobaba el vínculo sin verificar el estado de la empresa. Una sesión ya iniciada conservaba identificadores y datos tras perder una vinculación.

## Goals / Non-Goals
Conservar las URL, los permisos, los componentes React y la selección inicial. Aplicar el cierre aprobado cuando deja de ser válida la empresa activa. El formulario GET companies.select-form y la ruta error.no-company para el acceso inicial sin empresas siguen pendientes de definición.

## Decisions
- EnsureUserIsAdmin consulta los identificadores vigentes mediante User::companies en solicitudes administrativas con empresa activa, incluida la ruta de refresco. Si el usuario perdió el vínculo o se desactivó la empresa, se limpia CompanyContext, se cierra sesión y se invalida la sesión con renovación de token. El aviso se entrega en status a Auth/Login. No se escoge otra empresa aunque quede una disponible.
- Si solo se solicita un destino inválido se responde 403 manteniendo la empresa actual válida. Los destinos válidos conservan el evento y la recarga de configuración y módulos. El refresco sincroniza también la configuración en la selección inicial de una única empresa.
- Depurar las empresas ya guardadas en sesión y resolver esa lista al generar las propiedades de Inertia para no enviar vínculos retirados. La incorporación de nuevas empresas al selector conserva su mecanismo de carga habitual.
- La exportación de empresas vuelve a ejecutar la consulta en cada solicitud. El listado y la exportación excluyen vínculos eliminados. La pantalla administrativa conserva la visibilidad de empresas inactivas con vínculo vigente para poder gestionarlas, aunque no se puedan seleccionar como empresa activa.

## Risks / Trade-offs
Se añade una consulta de identificadores por petición administrativa con empresa activa. Se elimina una caché de cinco minutos en la exportación. Medir su coste con volúmenes representativos en la revisión de rendimiento. La vigencia se comprueba al recibir una petición, sin desconexión remota instantánea. Los módulos se recargan al cambiar o refrescar empresa. No se ha modificado la política de contratación de módulos ni se han certificado todavía todos los dominios.

## Migration Plan
Repetir tests/Feature/CompanySessionTest.php y la suite completa en copias desechables con datos sintéticos. Contrastar con la referencia en una copia separada. Revertir los tres archivos PHP de aplicación recuperaría las incidencias de separación. No hay migraciones ni cambios de dependencias.
