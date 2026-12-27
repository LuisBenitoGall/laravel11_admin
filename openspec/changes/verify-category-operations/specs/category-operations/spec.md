## ADDED Requirements
### Requirement: Categorías por empresa
El CRM SHALL separar las categorías de cada empresa y módulo.
#### Scenario: Listado y hermanos
- **WHEN** se consulta el listado o los hermanos de un nodo
- **THEN** se respeta la empresa activa, el entorno y los filtros.
#### Scenario: Traducciones
- **WHEN** se intenta traducir una categoría de otra empresa o sin permiso
- **THEN** se deniega la escritura sin modificarla.
#### Scenario: Asignación
- **WHEN** se consulta, agrega o retira un vínculo
- **THEN** se respeta la empresa activa incluso para Super Admin.
#### Scenario: Vínculo histórico incoherente
- **WHEN** la fila intermedia es local pero su categoría es ajena
- **THEN** la consulta no muestra identificadores ni detalles de la categoría ajena.
#### Scenario: Reemplazo de traducciones
- **WHEN** se envía el campo translations como array con permiso de actualización
- **THEN** se guarda el contenido completo como JSON, admitiendo el array vacío y rechazando la ausencia del campo sin cambiar datos.
#### Scenario: Lotes parciales
- **WHEN** se mezclan categorías válidas con inactivas, ajenas o de otro módulo
- **THEN** se procesan solo las activas locales del módulo y se conserva la imposibilidad de retirar inactivas.
#### Scenario: Funciones incompletas
- **WHEN** se solicita la operación masiva autorizada o los listados de usuarios, productos y proyectos
- **THEN** se conserva el 204 sin cambios de datos y los listados actuales de sectores.
