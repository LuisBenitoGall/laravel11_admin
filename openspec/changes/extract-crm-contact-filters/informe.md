# 14.1.I.2 · Extracción de filtros de contactos CRM

Base bf8f475d. [CrmContactFilters](../../../app/Services/CrmContactFilters.php) separa las doce definiciones y nueve controles del listado. El selector de ubicación agrupa país, provincia, localidad y código postal. El método más largo del servicio ocupa 33 líneas frente a las 163 de adHocFilterDefinitions. Se conserva el aplicador común. En dataQuery solo cambia el origen de las definiciones. No se modifican la unión principal, el orden, la leyenda, la importación ni los permisos.

## Pruebas y evidencias

En una copia privada se adaptó temporalmente CrmContactFiltersTest mediante ReflectionMethod para consultar los dos métodos privados antes de extraerlos. Una sonda adicional guardó las configuraciones completas ES y EN con los centros vacíos y el SQL y los parámetros de los doce filtros sobre User::query(). Antes y después de la extracción pura pasaron 30 pruebas con 784 aserciones incluida la sonda. Los dos JSON tuvieron idéntica huella SHA-256, 1177e5c0fdded06df452197c9f8b4cb8fd54f76fa18ee6f53a1e3fe0a73f0acf. La huella depende del año de ejecución y del dialecto SQL.

- [Pruebas de filtros](../../../tests/Feature/CrmContactFiltersTest.php) verifican las reglas, campos desconocidos, parámetros, sexo antiguo, rangos, validación y código postal.
- [Pruebas de ventas](../../../tests/Feature/CrmSalesTest.php) verifican el constructor con empresas cruzadas, filtros comerciales, centros locales activos ordenados, controles, idiomas y coincidencia de IDs con exportaciones de contactos y leads.
- CrmContactFilterLegendTest, CrmContactsIndexCreatedAtTest, CrmContactTest y CostCenterCoverageTest completan el grupo de regresión.

Se usó la copia privada check141i2 con PHP 8.4.27, PHPUnit 12.5.37, SQLite en memoria, caché y sesión array, servicios simulados y conexiones externas bloqueadas. Sin archivos de entorno ni configuración cacheada. PHP se ejecutó fuera del sandbox por las limitaciones de permisos de 14.1.B. Las sondas temporales se retiraron. Para repetir las pruebas mantenidas exclusivamente en una copia con el mismo aislamiento y protección de red activa, ejecutar desde su raíz el grupo siguiente.

~~~sh
php vendor/bin/phpunit --do-not-cache-result tests/Feature/CrmContactFiltersTest.php tests/Feature/CrmContactFilterLegendTest.php tests/Feature/CrmContactsIndexCreatedAtTest.php tests/Feature/CrmSalesTest.php tests/Feature/CostCenterCoverageTest.php tests/Feature/CrmContactTest.php
~~~

La extracción conserva inicialmente el error de columna ambigua reproducido por separado en el listado real con created_between. La corrección autorizada corresponde al cambio qualify-crm-contact-created-range. No se ejecutó MySQL, navegador ni regresión integral de la rama. No se regeneró la entrega.
