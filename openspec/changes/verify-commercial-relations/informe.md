# Clientes, proveedores y contactos

## Evidencia funcional

CommercialRelationsTest reproduce el alta desde formulario y listado, un segundo envío de la misma relación, la apertura de la ficha, la actualización de datos compartidos, el alta de contactos, la modificación de estado y el borrado lógico. Se comprueba que la relación inversa y la empresa maestra se conserven, que la exportación deje de incluir la baja y que cambiar de empresa cambie los resultados.

Se reprodujeron errores 500 en fichas sin relación y al guardar con crm_account_id enviado como texto false. El guardado original escribía en la empresa antes de comprobar la cuenta. Se verifican el rechazo sin escritura de una cuenta ajena o correspondiente a otra ficha y la sincronización de una cuenta válida.

CrmContactTest comprueba que la exportación deje de incluir el contacto eliminado sin borrar al usuario. UsersTableContextAwareDeleteTest cubre desvinculación de cuenta, contacto sin cuenta y rechazo entre empresas. CrmContactsImportIdentityGateTest y CrmContactsImportAccountDedupeTest ejercitan el XLSX de contactos, la identidad mínima, la resolución de duplicados y la separación de cuentas por empresa.

## Decisiones de permisos

| Operación | Requisito |
|---|---|
| Guardar desde clientes | companies.update y customers.update |
| Guardar desde proveedores | companies.update y providers.update |
| Crear cliente nuevo | customers.create |
| Crear proveedor nuevo | providers.create y customers.create |
| Vincular desde listado | Se conserva el acceso de la ruta administrativa sin permiso específico de alta |

Las dos últimas filas reflejan una discrepancia conservada por decisión expresa. Un administrador sin permiso de creación puede vincular desde listado. Revisar esta excepción antes de ampliar el acceso al panel.

## Pendientes heredados

- No se implementaron customers.update ni providers.update. La pantalla visible usa companies.update. Tampoco se implementaron customers.import, providers.import, customers.show o providers.showProvider. La importación comprobada es la de contactos CRM.
- El botón de estado utiliza company.status en ambos listados, mientras que el controlador cambia customer_providers.status. Se verificó en base de pruebas que solo cambia el vínculo solicitado. Queda decidir cómo representar el estado comercial cuando difiere del estado de la empresa.
- No se modificaron las reglas de selección de empresas desde el listado de altas ni la lógica de reactivación de vínculos eliminados. No se hicieron operaciones sobre producción.

## Resultado final

190 pruebas y 1 113 aserciones por motor en SQLite y MySQL, sin errores, fallos ni omisiones. Se añadieron 25 casos de CommercialRelationsTest y uno de CrmContactTest. Se detuvo el servidor MySQL de pruebas.
