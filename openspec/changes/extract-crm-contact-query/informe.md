# 14.1.I.3 — Consulta de contactos y leads

Base 9770904d en refactor_laravel13. CrmContactQuery separa agrupación, relación principal, búsqueda por nombre y empresa, filtros de columna, fechas y orden. El controlador entrega empresa de sesión y modo de la ruta. Conserva recursos, permisos, paginación y exportación.

## Reproducción

En copia desechable sin .env ni caché de configuración, con PHP 8.4.27, APP_ENV=testing, servicios simulados y tráfico externo bloqueado, ejecutar con las pruebas nuevas antes y después de la extracción. Usar SQLite en memoria y repetir con esquema exclusivo desechable en MySQL 8.4.3 local, verificando antes el directorio de datos.

    php vendor/bin/phpunit --do-not-cache-result tests/Feature/CrmContactFiltersTest.php tests/Feature/CrmContactFilterLegendTest.php tests/Feature/CrmContactsIndexCreatedAtTest.php tests/Feature/CrmSalesTest.php tests/Feature/CostCenterCoverageTest.php tests/Feature/CrmContactTest.php

| Motor | Antes | Después |
| --- | --- | --- |
| SQLite | 31 pruebas, 950 aserciones | 31 pruebas, 950 aserciones |
| MySQL | 31 pruebas, 950 aserciones | 31 pruebas, 950 aserciones |

El primer ensayo MySQL detectó la referencia fija al usuario 1 en la lista de marketing de la prueba de filtros avanzados. Se usó el actor sintético para created_by y updated_by en ambas mediciones. La fábrica permanece intacta.

CrmSalesTest cubre los dos escenarios con test_all_pages_match_export_and_choose_the_main_local_relationship_per_scope. Compara los IDs esperados con la exportación y cada página en orden descendente por nombre, con tres contactos y dos leads. Comprueba cargo y departamento, desempate, baja, ID individual y exclusión de otra empresa aunque se envíen parámetros contradictorios. test_lead_export_preserves_its_distinct_access_contract conserva la diferencia de acceso entre listado y exportación.

Instancia privada cerrada. Coinciden los hashes de los tres PHP probados y los de trabajo. Sintaxis PHP y git diff --check correctos. OpenSpec estricto global con 118 elementos válidos. Alcance focalizado, sin navegador ni regresión integral de rama. El orden entre nombres idénticos conserva el comportamiento previo.