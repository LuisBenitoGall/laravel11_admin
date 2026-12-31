# 14.1.G · Errores visibles y diagnóstico interno

Base c5511b19 de refactor_laravel13. Se mantuvieron rutas, permisos, validaciones de negocio y tratamiento transaccional. Sin migraciones, cambios de interfaz ni conexiones con Brevo.

## Casos verificados

| Caso | Resultado | Prueba |
|---|---|---|
| Selector de tipos contables | Se mantiene el HTTP 500 con la clave error y mensaje traducido, sin incluir el detalle de la excepción. | FinancialCatalogTest, test_account_selector_hides_exception_details |
| Archivo CRM ilegible | Se conserva el retorno al formulario con error en file y sin altas. | CrmContactsImportIdentityGateTest, test_unreadable_workbook_hides_exception_details |
| Excepción por fila | Se revierte la escritura fallida y se continúa con la siguiente. Se conservan el número, los datos de corrección y las causas conocidas como falta de identidad. | CrmContactsImportIdentityGateTest, test_failed_import_row_hides_exception_details_and_continues |
| Lista de marketing | JSON e Inertia mantienen brevo_sync_status y omiten brevo_sync_error. El atributo sigue disponible internamente y en la base. | MarketingCampaignTest, test_list_serialization_hides_exception_details_but_keeps_internal_diagnostic |
| Aviso obsoleto | El método se probó directamente con un servicio simulado. No se conectó a ninguna ruta ni se despachó trabajo. | MarketingCampaignTest, test_legacy_brevo_alert_hides_exception_details_without_dispatching |

El aviso identificado en la auditoría pertenecía a exportToBrevo_DEPRECATED. El método activo exportToBrevo ya devolvía una traducción al fallar el despacho. El cambio de serialización se aplica a todas las representaciones Eloquent del modelo MarketingList. No elimina diagnósticos almacenados ni altera la sincronización.

[ExceptionContext](../../../app/Support/ExceptionContext.php) limita los nuevos registros a clase, archivo base y línea. La operación identifica el origen y cuando corresponde se añade el número de fila o el ID de lista. No se pasa el mensaje bruto, el objeto de excepción ni el contenido del formulario. Las traducciones se contrastaron en español e inglés.

## Reproducción

La copia privada check141g usó PHP 8.4.27, PHPUnit 12.5.37, SQLite en memoria, caché y sesión array, colas y servicios simulados según caso, bloqueo de conexiones externas y temporales dentro de la copia. Sin archivos de entorno ni configuración cacheada. PHP se ejecutó fuera del sandbox por las limitaciones de permisos de 14.1.B.

Los dos primeros casos fallaron antes de corregir las respuestas. Dos sondas temporales confirmaron además la transmisión de marcadores sintéticos en failed_rows y en la lista JSON e Inertia. Las sondas se sustituyeron por pruebas de regresión. Para repetir solo en una copia con el mismo aislamiento, ejecutar desde su raíz el siguiente comando con la protección de red activa.

~~~sh
php vendor/bin/phpunit --do-not-cache-result tests/Feature/FinancialCatalogTest.php tests/Feature/CrmContactsImportIdentityGateTest.php tests/Feature/MarketingCampaignTest.php tests/Feature/BrevoMarketingListExportTest.php
~~~

Resultado de 76 pruebas y 1623 aserciones sin fallos. Sintaxis comprobada en ocho archivos PHP y lectura JSON de ambos idiomas. Las huellas de los diez archivos coinciden con la copia ensayada.

La revisión se limita a estas salidas. Se conservan las validaciones específicas de extensión y MIME de documentos y no se revisaron todos los registros internos del CRM. No se ejecutó MySQL, navegador, compilación ni regresión global. No se regeneró la entrega.
