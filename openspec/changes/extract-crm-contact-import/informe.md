# 14.1.I.4 — Importación Excel de contactos CRM

Base 30458b82 de refactor_laravel13. CrmContactController conserva el contexto de empresa, la validación del archivo, los mensajes, los límites y la respuesta de sesión. CrmContactWorkbook lee la hoja activa y entrega filas por número de Excel. Sigue cargando la hoja completa antes de aplicar el límite de mil filas.

CrmContactImporter utiliza el normalizador existente, exige identidad personal y ejecuta una transacción de Laravel por fila. Conserva la búsqueda global de usuario por correo y después NIF, la prioridad de NIF de empresa sobre nombre normalizado y el contacto local. La columna Q permanece desactivada. Reimportar actualiza los campos del contacto sin sustituir su cuenta. Se mantienen los teléfonos globales, tipos y subtipos locales y el diagnóstico saneado.

## Reproducción

Usar una copia desechable del proyecto sin .env ni caché de configuración, APP_ENV=testing, PHP 8.4.27, temporales privados, caché y sesión en memoria, correo simulado y conexiones externas bloqueadas. Ejecutar con SQLite en memoria y después con MySQL 8.4.3 exclusivo en loopback, comprobando el directorio privado antes de crear el esquema de pruebas.

    php vendor/bin/phpunit --do-not-cache-result tests/Feature/CrmContactsImportIdentityGateTest.php tests/Feature/CrmContactsImportAccountDedupeTest.php tests/Feature/CrmContactFiltersTest.php tests/Feature/CrmContactFilterLegendTest.php tests/Feature/CrmContactsIndexCreatedAtTest.php tests/Feature/CrmSalesTest.php tests/Feature/CostCenterCoverageTest.php tests/Feature/CrmContactTest.php

CrmContactsImportIdentityGateTest cubre los libros vacíos, ilegibles y de 1001 filas, identidad, teléfono válido, reimportación y aislamiento, denegación sin permiso con módulo CRM activo, reversión de usuario, teléfono y cuenta al fallar el contacto y continuación con la segunda fila. CrmContactsImportAccountDedupeTest cubre la prioridad de coincidencias y el aislamiento de cuentas.

La referencia incorpora las pruebas de caracterización. La primera simulación sin permiso redirigía por falta del módulo en sesión. Se corrigió la sesión sintética y se verificó el 403 antes de extraer. La medición final añade un caso XLS con dos hojas y cabeceras reordenadas, espaciadas e incompletas.
| Motor | Controlador original | Extracción con prueba XLS adicional |
| --- | --- | --- |
| SQLite | 50 pruebas, 1074 aserciones | 51 pruebas, 1078 aserciones |
| MySQL | 50 pruebas, 1074 aserciones | 51 pruebas, 1078 aserciones |

Sin fallos en ambas mediciones. Instancia privada cerrada. Coinciden los hashes de los cuatro PHP. Sintaxis y git diff --check correctos. OpenSpec estricto global con 119 elementos válidos. Regresión focalizada sin navegador ni suite integral.
