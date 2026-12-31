# 14.1.F · Páginas Inertia ausentes o vacías

Revisión de 47d14531 en refactor_laravel13. Por decisión del responsable se conserva el comportamiento actual de las cinco vistas rápidas. **Abrir sus URL directamente produjo HTTP 500 en el ensayo local.** No se ha corregido, ocultado ni convertido ese fallo en un requisito. El alcance de la fase es documental.

## Vistas rápidas

| Ruta | Componente de página | JSX en Git | JSON | HTML directo | Inertia |
|---|---|---|---:|---:|---:|
| companies.show | Admin/Company/Show | Vacío | 200 | 500 | 200 |
| crm-accounts.show | Admin/CrmAccount/Show | Ausente | 200 | 500 | 200 |
| marketing-lists.show | Admin/MarketingList/Show | Vacío | 200 | 500 | 200 |
| products.show | Admin/Product/Show | Ausente | 200 | 500 | 200 |
| users.show | Admin/User/Show | Vacío | 200 | 500 | 200 |

- [ShowRegister](../../../resources/js/Components/showRegister/ShowRegister.jsx#L29) solicita JSON. Los cinco controladores devuelven data cuando expectsJson() es verdadero. Se comprobó esa respuesta con los permisos y contextos de las pruebas existentes. En cuentas CRM se repitió la medición tras cambiar la empresa activa.
- [La plantilla HTML](../../../resources/views/app.blade.php#L57) pide a Vite el JSX del componente. Los cinco fallos mostraron ViteException por entrada ausente del manifiesto. El ensayo usó recursos compilados y SSR deshabilitado.
- Inertia devolvió el nombre de componente esperado y la cabecera X-Inertia. Ninguno de los cinco destinos figura en el manifiesto. [Cliente](../../../resources/js/app.jsx#L19) y [SSR](../../../resources/js/ssr.jsx#L14) buscan el JSX por nombre. Los tres archivos vacíos carecen de componente exportado. No se considera operativa la navegación a página completa. No se ejecutó el navegador ni el servidor SSR.

## Conciliación con 14.1

Se contrastó cada línea del [inventario de 19 llamadas](referencias.tsv) con el controlador, Git y el manifiesto. Hay 14 llamadas a JSX ausentes y cinco a JSX vacíos. Son 18 destinos distintos porque Order y WorkOrder solicitan el mismo componente Admin/Order/Index.

| Alcance | Llamadas | Interpretación |
|---|---:|---|
| Vistas rápidas | 5 | La respuesta depende del tipo de petición, como recoge la tabla anterior. |
| Índices protegidos por UnimplementedIndex | 8 | Nueve rutas, ya que las dos de presupuestos comparten el índice. El middleware devuelve Errors/NotImplemented con 501 antes del controlador para el acceso autorizado. |
| Acciones sin ruta directa identificada | 6 | BudgetPattern create y edit, Effect edit y Vehicle create, show y edit. No se han habilitado ni probado por HTTP. |

Los nueve índices ya forman parte de las [74 limitaciones anteriores](../audit-crm-technical-debt/limitations.tsv). Las otras ramas se documentan aparte y no se suman como rutas nuevas. En particular, el destino Invoices/Index está en plural y no coincide con Invoice/Index.

De los 13 JSX vacíos en resources/js/Pages, cuatro son distintos destinos de las 19 llamadas. Los otros nueve bajo Admin son AccountingAccountType/Show, Crm/Index, Customer/Show, Invoice/Edit, Invoice/Index, Marketing/Index, Provider/Show, User/Partials/UserCompaniesData y User/Partials/UserContactData. Ninguno de los 13 figura en el manifiesto. La revisión no concluye que se puedan borrar.

## Reproducción y límites

Copia privada check141f desde Git con PHP 8.4.27, PHPUnit 12.5.37, SQLite en memoria, caché y sesión array, servicios externos bloqueados, datos sintéticos y configuración sin cachear. Ejecución fuera del sandbox por las limitaciones de permisos de PHP observadas en 14.1.B. Se reutilizó el manifiesto de 14.1.D tras verificar que no cambiaron recursos, traducciones, configuración Vite ni bloqueos del cliente.

En una copia desechable se instrumentaron los cinco casos de tests/Feature indicados abajo, inmediatamente antes de su petición JSON autorizada. Para cada URL se ejecutó getJson, GET con Accept text/html y GET con Accept text/html, application/xhtml+xml, X-Requested-With XMLHttpRequest, X-Inertia true y X-Inertia-Version igual a Inertia::getVersion(). Se verificaron data y el componente de la respuesta Inertia. Las sondas no se incorporaron al código versionado.

| Clase | Caso |
|---|---|
| CompanyAdministrationTest | test_company_directory_only_lists_memberships |
| CrmAccountOperationsTest | test_list_export_and_quick_view_follow_the_active_company |
| MarketingCampaignTest | test_list_lifecycle_and_foreign_member_sources |
| ProductCatalogTest | test_private_quick_view_needs_index_permission_and_active_company |
| UserOperationsTest | test_quick_view_uses_session_for_crm_and_keeps_global_memberships |

La primera ejecución exigía HTML 200 y fallaron los cinco casos. La segunda registró el estado HTML sin exigir éxito y verificó JSON e Inertia. Con los tres casos de RemainingReadRoutesTest sobre índices incompletos pasaron ocho pruebas y 328 aserciones. Se comprobó 403 sin permiso, 501 autorizado, el aviso Inertia para Super Admin y la redirección sin módulo contable para efectos y facturas. Los HTTP 500 permanecen abiertos. Sin regresión global ni cambios de aplicación, despliegue o regeneración de la entrega.
