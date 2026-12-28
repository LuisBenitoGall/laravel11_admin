# Fase 11.3 — Destinos y permisos de categorías

Base a5e79454 de refactor_laravel13. Solo documentación y pruebas de caracterización. La decisión final aplaza el rechazo íntegro de lotes con destinos inexistentes o sin acceso.

## Contrato observado

Las rutas de administración categorizables.list, assign y unassign comparten los controles web, auth, admin_user, company y current_company. No exigen permisos específicos de categoría ni de edición de la ficha. El árbol categories.tree conserva su autorización independiente mediante CategoryPolicy.

Las fichas de cuenta CRM y cliente envían Company con sectors y la de usuario envía User con users. El controlador admite tipos de texto y destinos enteros sin comprobar su existencia, baja lógica ni relación con la empresa activa. La consulta de vínculos no carga la ficha del destino. La tabla puede contener referencias huérfanas. La ausencia de una comprobación de destino sigue siendo un riesgo y no se han depurado registros históricos.

Los vínculos pertenecen a la empresa activa. El listado filtra también la empresa, el módulo y la baja de la categoría. Asignar y retirar solo procesa las categorías activas válidas del módulo y empresa. Una selección mixta aplica la parte válida. Si ninguna categoría es válida, asignar devuelve 422 y retirar devuelve 204. Las inactivas pueden seguir visibles y no se retiran hasta reactivarlas.

## Evidencia reproducible

En una copia aislada de laravel11_admin con PHP 8.4, configuración de pruebas verificada, datos sintéticos, red externa bloqueada y servicios simulados, ejecutar vendor/bin/phpunit --do-not-cache-result --filter CategoryOperationsTest.

- test_current_links_accept_an_unresolved_type_without_specific_permissions cubre el ciclo de un tipo sintético sin permisos específicos.
- test_current_batches_include_missing_targets_alongside_existing_ones comprueba la asignación y retirada de ambos identificadores para User y Company sin crear la entidad ausente.
- test_user_assignments_do_not_cross_companies, test_inconsistent_link y test_mixed_batches comprueban empresa activa, categorías ajenas, inactivas y de otro módulo.
- SQLite en memoria con CategoryOperationsTest, CommercialRelationsTest y CrmAccountOperationsTest, 55 pruebas y 679 aserciones correctas. Suite completa en SQLite con 436 superadas de 437 y 6340 aserciones. Una omisión conocida en ContactDataTest por la nulabilidad de company_id exclusiva de MySQL.
- Inventario de 488 rutas idéntico a 11.2. Validación estricta de OpenSpec con 71 elementos correctos. Sintaxis PHP y git diff --check correctos. Sin cambios en React ni compilación o pruebas de navegador.
- MySQL 8.4 desechable, solo CategoryOperationsTest. 13 pruebas y 180 aserciones correctas, cierre verificado.
