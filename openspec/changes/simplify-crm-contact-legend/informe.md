# 14.1.I.1 · Inventario y leyenda de filtros CRM

Base c3a5b5aa de refactor_laravel13. Primera subfase de 14.1.I. Se cambia únicamente el armado de table.activeFiltersLegend. [CrmContactController](../../../app/Http/Controllers/Admin/CrmContactController.php) recibe [CrmContactFilterLegend](../../../app/Services/CrmContactFilterLegend.php) en index. Tanto contactos como leads siguen utilizando el mismo listado.

## Caracterización y equivalencia

La leyenda tenía 195 líneas y 27 decisiones según el analizador de 14.1. El nuevo servicio tiene siete métodos propios de 4 a 22 líneas con un máximo de siete decisiones por método. Se separan cabeceras, texto, rangos, opciones de negocio y ubicaciones. Sigue resolviendo los nombres geográficos con las claves anteriores durante siete días. El centro de coste se consulta en la empresa activa de la sesión, sin reutilizar datos de otra empresa.

| Comprobación | Evidencia |
|---|---|
| 19 entradas combinadas en español e inglés | [CrmContactFilterLegendTest](../../../tests/Feature/CrmContactFilterLegendTest.php) contrasta las cinco propiedades y el orden exacto. Incluye formatos de sexo, texto, fechas, tipo de negocio, centro, año y caché de ubicación. |
| Valores omitidos y antiguos | Se conserva el cero textual, el ID como alternativa y la diferencia previa entre un rango sin claves que muestra «—» y dos cadenas vacías que no generan etiqueta. El filtro phones no añade etiqueta en esta versión. |
| Listados y selección de empresa | [CrmSalesTest](../../../tests/Feature/CrmSalesTest.php) contrasta contactos y leads en dos idiomas con una empresa ajena indicada en la URL. Incluye cobertura existente de selección para listas, exportación y permisos. |
| Centros de coste | CostCenterCoverageTest comprueba el nombre local y el identificador sin nombre para una referencia ajena incluso con Super Admin. |
| Fechas y consultas | CrmContactsIndexCreatedAtTest y CrmContactTest cubren presentación de fechas, acentos, contactos sin correo, bajas y cambios de contexto. |

Antes y después pasaron las mismas **25 pruebas con 554 aserciones**. Antes de extraer, la copia privada invocó activeFiltersLegend mediante ReflectionMethod solo en el adaptador de la nueva prueba. Después llamó al servicio como queda en Git. Las pruebas HTTP se ejecutaron igual en las dos pasadas. El analizador de 14.1 comparó los cuerpos normalizados de los 18 métodos originales. Solo cambió index y se retiró activeFiltersLegend. Los otros 16 coinciden, incluidos dataQuery, filteredData e importStore.

Para repetir en una copia sin entorno ni caché de configuración, usar PHP 8.4.27, PHPUnit 12.5.37, SQLite en memoria, sesión y caché array, servicios simulados y conexiones externas bloqueadas. Se utilizó check141i1 con los recursos compilados de 14.1.H y PHP fuera del sandbox por las limitaciones de permisos documentadas. Desde la copia aislada con la protección de red activa se ejecutó el grupo siguiente.

~~~sh
php vendor/bin/phpunit --do-not-cache-result tests/Feature/CrmContactFilterLegendTest.php tests/Feature/CrmContactsIndexCreatedAtTest.php tests/Feature/CrmSalesTest.php tests/Feature/CostCenterCoverageTest.php tests/Feature/CrmContactTest.php
~~~

Se verificó sintaxis y coincidencia SHA-256 con la copia para los cuatro archivos PHP. No se ejecutaron MySQL, navegador, compilación del cliente ni regresión global. No se alteró la entrega candidata.

## Inventario y secuencia propuesta

El [inventario de métodos](metodos.tsv) se obtuvo con [backend.php](../audit-crm-technical-debt/backend.php) sobre los 446 archivos PHP de app incluidos los nuevos, sin errores de análisis. Tras la extracción quedan 44 métodos de 100 líneas o más, 20 de consola, 22 HTTP, uno de modelo y uno de servicio. El umbral solo identifica candidatos. No se invocaron los comandos. El método myLogica de 341 líneas debe contrastarse con el flujo de handle antes de decidir si corresponde a 14.1.K.

| Subfase | Responsabilidad | Condición de cierre |
|---|---|---|
| I.1 completada | Presentación de filtros CRM | Equivalencia de leyendas, contexto de empresa y filas antes y después. |
| I.2 propuesta | CrmContactController, separar definiciones de filtros avanzados (163 líneas), configuración visual y opciones locales | Contrastar claves, tipos, reglas y resultados en contactos, leads y constructor de listas. Mantener sin cambios la consulta base. |
| I.3 propuesta | CrmContactController, dataQuery (244 líneas), unión de contactos, selección principal, búsqueda y orden | Comparar IDs y orden por empresa en todas las páginas y en la exportación. Incluir relaciones múltiples y probar SQL en MySQL desechable. |
| I.4 propuesta | importStore (230 líneas), lectura, normalización, resolución de identidad y persistencia | Verificar deduplicación, teléfonos, pertenencia, errores por fila y reversión. Separar lectura de escritura en pasos independientes. |
| I.5 propuesta | UserController, edit (178 líneas), consultas y presentación del perfil | Contrastar perfil propio, maestro global, permisos y contexto CRM. Separar las escrituras y los envíos de correo de la primera extracción. |
| I.6 propuesta | Schedule/Index (829 líneas), selección de agendas, modales y sincronización | Probar propietario, editor y lector, navegación y fallos de Google simulado. |
| I.7 propuesta | CompanyNotes y UserNotes (826 y 820 líneas), orden, recordatorios, edición y archivo | Verificar empresa activa y notas históricas de solo lectura por separado. Dejar la consolidación compartida para 14.1.J. |

Otros nueve componentes superan 500 líneas. UserPersonalData, DocumentGallery e Index de CompanySetting concentran formularios, archivos y configuración. CrmContact/Index, DropzoneGallery, ManagePhones, CategoryAssigner, MarketingCampaign/Create y ManageUserAddresses requieren pruebas específicas de interacción antes de plantear otra extracción. No se propone reescribirlos por su tamaño. Se recomienda repetir la regresión de rama tras las subfases y antes de regenerar la candidata.
