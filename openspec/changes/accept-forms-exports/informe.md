# 13.6.4 · Formularios y exportaciones

Base 72dbea3f más [restore-list-exports](../restore-list-exports/proposal.md). Alcance local. La aceptación global sigue pendiente.

## Formularios

[Resultados de nueve envíos](formularios.tsv). Chrome con Playwright, PHP 8.4.27, SQLite privada, usuario sintético Super Admin y empresa seleccionada. Se comprobó la restricción HTML y se desactivó solo para el envío vacío. Los tres rechazos dejan cero filas y un error de validación. Cada alta válida añade una fila. Repetir el nombre añade otra en Productos y Unidades. Listas de marketing lo rechaza sin duplicar. Los 302 se contrastaron con errores Inertia y conteos persistidos. No se modificó la regla de duplicados.

## Exportación

[33 recorridos](exportaciones.tsv) con dos descargas por pantalla. Las columnas de formato indican HTTP de las peticiones, formato con número de filas de datos en Excel y cantidad de diálogos. Las dos peticiones por formato de Funcionalidades se registran juntas. Se leyeron los XLSX y se comprobó cabecera y final del PDF. En 15 pantallas había datos y en 18 solo se comprobó el caso vacío. En Productos se verificaron las dos filas Sample164 y la exclusión de los otros nombres en ambos formatos. Se verificaron 44 cuerpos HTML por hash. Sin excepciones JavaScript.

Antes de la corrección, Cuentas contables, Categorías, Campañas y Listas de marketing generaban archivos sin petición de datos. Después, las ocho descargas reciben HTTP 200 y cada XLSX contiene una fila. Se comparte la consulta del índice, sin paginación ni caché de resultados. Categorías mantiene el acceso de su grupo y la normalización de entorno. Contabilidad exige el módulo y accounting-accounts.index. Marketing exige marketing y el permiso específico de índice del FormRequest.

Las tres pruebas test_export_respects_listing_scope_filters_and_current_data de AccountingOperationsTest, CategoryOperationsTest y MarketingCampaignTest contrastan datos ajenos, filtros y una segunda lectura tras cambios. También verifican denegaciones en Contabilidad y Marketing y la separación por módulo y ausencia de paginación en Categorías. Suite SQLite en memoria con servicios bloqueados, 473 pruebas, 7345 aserciones, 472 superadas y una omitida en ContactDataTest porque las notas históricas con empresa nula requieren MySQL.

## Incidencias abiertas

Con catálogos vacíos, la apertura de Bancos falló en SQLite por ON CONFLICT sin índice único compatible y Divisas por duplicidad de currencies.slug. Se reprodujeron las descargas con una fila inicial por catálogo. Queda verificar la inicialización vacía en MySQL desechable antes de decidir cambios. El primer ensayo de Productos esperaba una fila pese al alta repetida y se ajustó el ensayo a las dos filas observadas. No se ha certificado el contenido de cada celda de cada PDF, todos los formularios del CRM ni la capacidad de producción.

## Repetición

Usar la copia privada reconstruida de 13.6.1 con la revisión bajo prueba, dependencias, compilación y Chrome de 13.6.2. Sin archivos de entorno, servidor de desarrollo ni cachés de configuración o rutas. Copiar en su raíz cgi164.cjs, walk164.cjs y run.ps1, router164.php.txt como router164.php y [bloqueo de red](../verify-marketing-navigation/ensayo/block.php.txt) como block.php. Ejecutar desde esa raíz con pwsh -NoProfile -File ./run.ps1. Solo se admite el directorio aislado indicado en el script. Se crea una SQLite nueva y se usa 127.0.0.1 en el puerto 18764. El resultado queda en results164.log. Para repetir el caso vacío omitir las dos altas de Bank y Currency en la copia de prueba y esperar fallo del recorrido. Para PHPUnit usar la configuración aislada de 13.6.1 con SQLite en memoria y --display-skipped.
