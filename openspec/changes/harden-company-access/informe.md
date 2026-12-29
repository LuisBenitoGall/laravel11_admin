# 13.2 · Permisos y aislamiento multiempresa

Base 51dc3810 de refactor_laravel13. Se conservan las URL, el esquema y el código de interfaz. Las siguientes decisiones sustituyen los contratos anteriores para la selección heredada, la sincronización de la ficha y los destinos de categoría.

## Cambios verificados

| Escenario | Antes | Contrato 13.2 |
| --- | --- | --- |
| [Selector heredado](../protect-company-selection/informe.md) | El GET podía cambiar la sesión y redirigía con 302. | Se mantiene companies.index. Sin permiso devuelve 403. Al alcanzar la acción devuelve 405 y Allow: POST. Mantiene empresa, contexto, ajustes y módulos. Usar POST /admin/companies/select con selectedCompany y protección de Laravel. No cambiar el método sobre la URL parametrizada antigua. |
| [Ficha CRM compartida](../protect-crm-account-ownership/informe.md) | companies.update permitía actualizar la cuenta vinculada sin autorización CRM. | Con crm_account_id se exige además la política update sobre la cuenta bloqueada de la empresa activa y de esa ficha. Permiso general o permiso propio con titular persistido coincidente. Un titular nulo o un identificador de propietario enviado por el cliente no otorgan acceso. Se conservan los permisos comerciales según la pantalla. |
| [Categorías](../protect-category-targets/informe.md) | Se podían consultar tipos libres y escribir lotes con referencias inexistentes. | La consulta, asignación y retirada validan tipo, entorno y vínculo local antes de escribir. Un destino inválido devuelve 403 y rechaza el lote entero incluso para Super Admin. Las categorías de un lote de destinos válidos mantienen la aplicación parcial previa y el tratamiento de inactivas. |

Company con sectors admite la empresa activa y empresas vinculadas como cliente, proveedor o empresa de una cuenta CRM local activa. La pertenencia del operador a otra empresa no basta para categorizarla. User con users admite miembros de la empresa activa o usuarios con contacto CRM activo en ella. Se excluyen destinos inactivos y bajas lógicas de destinos y relaciones. Una comprobación conjunta del lote evita consultas individuales por destino. No se modifican referencias históricas. La prueba no simula revocación concurrente durante una escritura.

## Excepciones conservadas por decisión expresa

- La conversión de cuenta CRM conserva la comprobación de cuenta local y coincidencia de identificadores. El servidor no añade customers.create ni providers.create según el destino aunque la interfaz los consulte.
- Los vínculos de categorías no requieren permiso específico adicional. El árbol mantiene su política independiente.
- company-modules.toggle sigue exigiendo company-modules.index. El listado ofrece activos de nivel 3, pero el POST continúa admitiendo módulos ocultos por nivel o estado.
- Los miembros de listas, la exportación a Brevo y las imágenes del maestro global conservan sus permisos actuales sin añadir marketing-lists.edit ni users.edit. Se mantienen los controles de lista local y el consentimiento de [13.1](../stabilize-brevo-sync/informe.md).
- La selección inicial companies.select-form es otra ruta y continúa pendiente. El GET heredado que devuelve 405 es una restricción deliberada, separada de las 74 limitaciones de 12.1. Actualizar las expectativas HTTP en la [regresión integral de rama](../stabilize-crm-release/regresion.md) sin borrar la evidencia anterior.

## Reproducción

Copia privada de laravel11_admin con 1116 archivos comparados por SHA-256. PHP 8.4, Laravel 13, entorno testing verificado sin configuración cacheada, SQLite en memoria y MySQL privado desechable por separado, correo en memoria y red externa bloqueada.

Antes del cambio se reprodujeron el 302 del GET, el 302 de guardado sin permiso CRM, el 200 de lectura con tipo desconocido y el 204 de asignación con un destino inexistente. En CompanySessionTest, CommercialRelationsTest y CategoryOperationsTest se revisaron las pruebas afectadas y se añadieron controles positivos y negativos, incluida la conservación del vínculo válido al rechazar una retirada mixta.

Ejecutar php vendor/bin/phpunit --do-not-cache-result en las copias verificadas. Para la selección específica usar el filtro siguiente.

    --filter 'CompanySessionTest|CommercialRelationsTest|CrmAccountOperationsTest|CategoryOperationsTest|CompanyAdministrationTest|MarketingCampaignTest|UserOperationsTest|BrevoMarketingListExportTest'

La selección pasó 137 pruebas con 1601 aserciones. La revisión estática confirmó las parejas de tipo y entorno en las fichas React y los dos selectores POST del panel. No se repitió el navegador ni la compilación en esta fase.

## Regresión completa de backend

| Motor | Aprobadas | Omitidas | Aserciones |
| --- | ---: | ---: | ---: |
| MySQL 8.4.3 | 468 | 0 | 7230 |
| SQLite en memoria | 467 | 1 | 7210 |

La única omisión es ContactDataTest::test_historical_notes_without_company_are_visible_but_read_only por la nulabilidad del esquema en SQLite. El caso pasó en MySQL. Se confirmó el cierre de la instancia privada. Los cinco archivos PHP modificados coinciden con los ensayados. Queda pendiente la regresión integral de 13.6.1.
