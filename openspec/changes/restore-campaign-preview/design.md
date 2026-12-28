## Context
El panel ShowRegister consume JSON pero la plantilla mostraba campos de contacto y un enlace CRM incorrecto. El modelo MarketingCampaign ya figura en CompanyResource.

## Decisions
Usar el permiso del listado, el enlace de modelo y el control de empresa existente incluso para Super Admin. Devolver únicamente identificador, nombre, código, tipo, fechas formateadas y autorización de edición. Mantener el estilo del panel y las traducciones del listado. Mostrar enlaces de edición solo con marketing-campaigns.edit.

## Risks
Las acciones de baja de tipos contables y selector inicial siguen incompletas por decisión expresa. Las escrituras heredadas de clientes, proveedores, usos y firma no se conectan. No cambiar las rutas efectivas de guardado y baja.
