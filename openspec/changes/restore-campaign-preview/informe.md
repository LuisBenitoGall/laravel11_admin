# Fase 11.8 — Vista rápida de campañas y rutas heredadas

Base bddfe5c0, rama refactor_laravel13. De las 488 rutas solo cambia marketing-campaigns.show. El inventario de acciones sin clase o método pasa de 66 a 65. No se eliminan rutas.

## Campañas

El listado y la vista rápida exigen marketing. El enlace de modelo y el control de empresa activa impiden abrir una campaña ajena incluso con Super Admin. La respuesta se limita a ID, nombre, código, tipo, fechas según idioma y can_edit. El nombre del listado y la acción del panel solo enlazan a marketing-campaigns.edit cuando el usuario tiene ese permiso. Se sustituyeron los campos de contacto de la plantilla por los del listado. No se modifican campañas ni se realizan envíos.

## Referencias revisadas

Se retiraron dos inicializaciones de useHandleDelete sin consumidores para accounts.delete en Account/Edit y AccountingAccount/Edit. Se mantiene la baja real de planes mediante accounts.destroy y la acción comentada en la ficha contable.

| Ruta pendiente | Comportamiento conservado |
| --- | --- |
| accounting-account-types.destroy | Listado y ficha ofrecen borrar con permiso, pero falta destroy. El catálogo global no admite baja lógica. La acción sigue fallando. |
| companies.select-form | refreshSession redirige aquí cuando faltan empresa seleccionada y contexto y hay varias empresas disponibles. Falta select. No se cambia el cierre por revocación ni la selección mediante POST. |
| accounting-accounts-usages.destroy | Falta unlinkUsage. No se encontró una llamada directa por nombre en React. |
| user-companies.signature.delete | Falta deleteSignature en UserCompanyController. La ficha de usuario llama a users.signature.delete en UserController. |
| customers.update | Falta update en CustomerProviderController. Queda una referencia en un manejador sin conectar al formulario visible, que usa companies.update. |
| providers.update | Misma situación en la ficha de proveedor. El guardado efectivo usa companies.update. |

## Evidencia

Copia aislada de laravel11_admin con PHP 8.4, configuración de pruebas verificada, servicios simulados, datos sintéticos y comunicaciones externas bloqueadas. Ejecutar vendor/bin/phpunit --do-not-cache-result --filter "MarketingCampaignTest|AdminRouteCoverageTest|CompanySessionTest|CommercialRelationsTest|AccountingAccountTest" en ambos motores y la suite completa en SQLite en memoria.

- Antes del cambio, las dos pruebas nuevas recibían 500. MarketingCampaignTest cubre lectura local, usuario sin permiso, independencia de edición, empresa indicada en la petición, cambio de empresa, Super Admin, fechas y baja lógica. AdminRouteCoverageTest verifica invitados e inventario. El observador registró 200, 401, 403 y 404.
- Selección SQLite y MySQL 8.4 desechable, 47 pruebas y 1552 aserciones por motor. Cierre MySQL verificado. Suite SQLite con 449 superadas de 450 y 6918 aserciones. Omisión conocida de ContactDataTest por la nulabilidad de company_id exclusiva de MySQL.
- Cliente y SSR compilados en la copia y localmente. Prueba aislada con React y renderToStaticMarkup, traducciones y navegación simuladas, para comprobar los cinco campos, ausencia de enlace sin permiso y destino con el ID 81 al permitir edición. Sin prueba visual de navegador.
- Verificados los nueve archivos de aplicación y pruebas contra la copia ensayada, sintaxis PHP, git diff --check y validación estricta de OpenSpec.
