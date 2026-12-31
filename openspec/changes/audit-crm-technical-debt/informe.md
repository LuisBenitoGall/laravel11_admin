# Fase 14.1 · Auditoría de código y deuda técnica

**laravel11_admin · refactor_laravel13 · 2e8531f80b07bef960cf2b66ba63e1f6493dc889**

La primera intervención recomendada es corregir la capitalización de las importaciones y comprobar la compilación en un sistema sensible a mayúsculas. En paralelo conviene definir la validación bancaria antes de alterar la escritura de identificadores. La paginación de movimientos tiene una corrección independiente de bajo coste. Ninguna corrección se aplica en esta auditoría.

## Intervenciones propuestas

P1 indica revisión prioritaria antes de promover la entrega, P2 una corrección acotada posterior y P3 mantenimiento gradual. El esfuerzo incluye pruebas. S afecta a un punto o patrón mecánico, M cruza capas y L requiere caracterización por módulo. Las ubicaciones corresponden al commit auditado. Las pruebas de cierre son propuestas pendientes.

| ID | Prioridad y esfuerzo | Evidencia e impacto | Prueba de cierre |
|---|---|---|---|
| 01 | P1 · S | 20 importaciones en diez archivos escriben ShowRegister para la carpeta showRegister. Véanse [Product/Index.jsx](../../../resources/js/Pages/Admin/Product/Index.jsx#L14) y [todas las referencias](references.tsv). La discrepancia existe en Git. Puede impedir resolver ambos componentes fuera de Windows. | Alinear solo los imports con Git. Exigir cero discrepancias y compilar cliente y SSR en volumen sensible a mayúsculas. Abrir vista rápida y botón. |
| 02 | P1 · S | [StockMovement/Index.jsx](../../../resources/js/Pages/Admin/StockMovement/Index.jsx#L203) usa stock_movements.index al cambiar de página. Pagination.jsx intercepta el enlace y [web.php](../../../routes/web.php#L943) registra stock-movements.index. Riesgo de interrupción al pasar a la segunda página. | Con dos páginas sintéticas comprobar avance y vuelta, filtros, orden, tamaño y empresa. Mantener el nombre registrado. |
| 03 | P1 · M | BankStoreRequest.php 27–28 y BankUpdateRequest.php 43–55 permiten longitudes incompatibles con [Bank.php](../../../app/Models/Bank.php#L35). El modelo elimina minúsculas antes de convertir a mayúsculas y asigna null si la longitud final es inválida. BankController.php 235–236 asigna ambos campos incluso si se omiten. Una edición puede borrar identificadores. | Acordar omisión, vacío y formato inválido. Probar LEI de 20 caracteres, SWIFT de 8 y 11, minúsculas, duplicado tras normalizar y conservación del valor previo ante error. Separar importación y edición. |
| 04 | P1 · M | [useTableManagement.jsx](../../../resources/js/Hooks/useTableManagement.jsx#L243) devuelve un array vacío ante respuesta no reconocida o excepción. TableExporter.jsx 79–103 y 112–137 puede guardar XLSX o PDF con cabeceras sin datos. Un fallo puede confundirse con cero resultados. | Simular error HTTP, respuesta mal formada, resultado vacío válido y resultado con filas. Distinguirlos en ambos formatos y evitar descargas fallidas. Conservar filtros y permisos. |
| 05 | P2 · M | BankController.php 103–105 reutiliza durante cinco minutos la exportación por petición. Puede quedar desfasada respecto al listado tras editar. | Repetir el mismo filtro antes y después de alta, cambio y baja. Comparar IDs y orden con la consulta completa del listado. |
| 06 | P2 · M | CrmAccountController.php 508 y ProductController.php 443 apuntan a páginas Show ausentes. CompanyController.php 270, MarketingListController.php 471 y UserController.php 912 apuntan a páginas vacías. La respuesta JSON de la vista rápida sigue otra rama. | Probar por separado JSON, navegación directa e Inertia, con y sin permiso. Acordar primero si la navegación directa forma parte del contrato. |
| 07 | P2 · M | AccountingAccountTypeController.php 281, CrmContactController.php 1106 y MarketingListController.php 833 transmiten mensajes de excepción a la respuesta o sesión. Pueden mostrar detalles internos. | Simular excepciones con un marcador sintético y comprobar mensajes traducidos, estado HTTP y registro interno sin datos de formularios. |
| 08 | P2 · S | ModalFunctionalityCreate.jsx 32 y Role/Edit.jsx 151 incluyen registros de interfaz a revisar. Hay 45 console.log, 64 console.error y 6 console.warn. | Revisar [cada uso](review.tsv), retirar trazas de datos de formulario y verificar que se conservan los avisos útiles y el comportamiento visible. |
| 09 | P3 · L | CrmContactController.php concentra consulta (210, 244 líneas), leyenda (738, 195) e importación (1077, 227). UserController.php tiene 2073 líneas. Schedule/Index.jsx tiene 829. La combinación de responsabilidades encarece cambios. | Caracterizar filtros, aislamiento, importaciones parciales, errores, propiedades Inertia y navegación antes de extraer una responsabilidad cada vez. |
| 10 | P3 · M | [Duplicación](duplicates.tsv) en DocumentController.php 400 y ProcessDocumentVariants.php 85, y tratamiento de fechas en PromoteCrmCampaignsExpress.php 300 y PromoteCrmMarketingLists.php 350. | Comparar imágenes y fechas límite con datos sintéticos. Compartir solo lógica equivalente y mantener separadas las autorizaciones y los efectos del trabajo en cola. |
| 11 | P3 · S | UserController.php 1563 contiene contactsDataQuery_DEPRECATED privado sin llamadas estáticas detectadas. La variante de 1724 sí tiene usos. DatePicker.jsx y constants/layout.ts carecen de importador local detectado. | Revisar referencias dinámicas, entradas de Vite y pruebas antes de proponer retirada. No eliminar por conteo. |
| 12 | P3 · S | openspec/project.md y CLAUDE.md conservan referencias históricas a Laravel 11. Pueden inducir a usar instrucciones anteriores a la migración. | Distinguir referencia original y plataforma candidata Laravel 13 / PHP 8.4. Contrastar instrucciones con bloqueos y guía de entrega antes de actualizar documentación. |

## Contratos y límites de la interpretación

- Las [492 rutas inventariadas en la entrega](../rebuild-local-release/informe.md) se contrastaron con el [registro previo](../classify-release-limitations/limitaciones.tsv). Coinciden los 74 nombres limitados, 65 sin declaración directa y nueve listados con respuesta 501 prevista. No se detectaron altas ni bajas en ese conjunto. Se conserva marketing.index sin método y la baja pendiente de tipos contables. AdminRouteCoverageTest.php es el control de referencia. La coincidencia de nombres no certifica el resto de rutas.
- Las 46 alertas de [referencias](references.tsv) se reparten entre 20 diferencias de capitalización, siete llamadas a nombres ausentes y 19 llamadas Inertia con página ausente (14) o vacía (5). Son ocurrencias que se solapan con las limitaciones. Cuatro llamadas a dashboard requieren confirmar uso de las pantallas heredadas. Las dos de profile corresponden a métodos deshabilitados por decisión previa. La séptima corresponde a 02.
- Entre las 19 llamadas hay ocho índices detrás del tratamiento 501, cinco ramas Show de 06 y seis llamadas a creación, edición o detalle de BudgetPattern, Effect y Vehicle sin ruta directa identificada en web.php. Dos nombres de ruta de presupuestos comparten el mismo índice. No se propone habilitar pantallas ni cambiar permisos.
- Se conserva la restricción de edición de divisas homónimas de 13.6.6. Las excepciones acordadas de permisos, maestro global y módulos ocultos requieren decisión expresa para cualquier cambio. Se mantiene la exigencia de empresa activa incluso para Super Admin.
- [Dependencias](../patch-release-dependencies/informe.md) recoge el resultado histórico de Composer y el aviso bajo aceptado de react-draft-wysiwyg. Mantener la prueba de la barra del editor y repetir auditorías con acceso autorizado antes de promover. No se consultaron registros externos en 14.1.
- [Regresión anterior](../resolve-release-references/informe.md) aporta 477 pruebas MySQL y 476 superadas con una omitida en SQLite. No se repitieron PHPUnit, navegador, compilación ni mediciones de carga en esta fase. El análisis no certifica rendimiento, seguridad ni funcionamiento en infraestructura real.

## Evidencia y reproducción

[Resumen](summary.json) · [Archivos](files.tsv) · [Métodos](methods.tsv) · [Limitaciones](limitations.tsv) · [Candidatos](review.tsv)

Se contrastaron 1046 archivos normalizando saltos de línea y cuatro manifiestos y bloqueos con la copia local de QA. El inventario incluye aplicación, arranque, configuración, base de datos, traducciones, recursos, rutas, fuentes públicas, almacenamiento versionado, pruebas y configuraciones seleccionadas en [audit.cjs](audit.cjs). Se excluyen dependencias instaladas, archivos no rastreados, scripts auxiliares de raíz fuera de la selección y entornos. Blade y SCSS se contabilizan sin validar su sintaxis. Los paquetes de iconos y datos extensos no se priorizan por tamaño.

PHP 8.4 pasó la comprobación de sintaxis de 675 archivos. El [analizador PHP](backend.php) y Babel no registraron errores de análisis en esos archivos y 281 fuentes JS/JSX/TS. En el ámbito analizado no se detectaron llamadas PHP de depuración de la lista del analizador ni bloques catch vacíos. Hay 13 archivos JSX vacíos. Se examinaron 131 llamadas Inertia literales, 1470 relaciones de importación, 74 referencias PHP y 324 llamadas JS literales a rutas. Quedan fuera de resolución automática 32 llamadas JS dinámicas. El análisis de llamadas excluye el cliente heredado app.js y la instantánea ziggy.js.

De 1853 métodos, 45 alcanzan 100 líneas. Quince archivos backend y doce de cliente alcanzan 500. Los contadores de decisiones son orientativos. Los 16 grupos de 49 métodos comparan cuerpos normalizados de al menos ocho líneas y 200 caracteres sin equiparar firmas ni responsabilidades. El tamaño y la coincidencia sirven para seleccionar revisiones.

Desde la raíz de la rama, ejecutar en PowerShell con Node y PHP 8.4. Se necesitan los analizadores ya instalados en qa173 y el inventario after137.json de candidate173. El script comprueba la revisión de las fuentes, la rama y la huella del inventario. Si faltan esas copias, los TSV quedan disponibles para revisión pero la reproducción completa requiere recuperar las entradas equivalentes.

~~~powershell
$dir = 'openspec/changes/audit-crm-technical-debt'
$base = 'storage/framework/crm-check-41'
$php = (Get-Item C:/laragon/bin/php/php-8.4*/php.exe).FullName
node "$dir/audit.cjs" $php "$base/qa173" "$base/candidate173"
if ($LASTEXITCODE) { throw 'Revisión incompleta' }
openspec.cmd validate audit-crm-technical-debt --strict
~~~

El análisis solo regenera evidencias dentro del cambio. La conmutación de preproducción y la autorización final siguen pendientes en [estabilización](../stabilize-crm-release/tasks.md).
