## ADDED Requirements

### Requirement: Productos, patrones y configuración
El CRM SHALL conservar los contratos funcionales y visuales de refactor-laravel13-php84 al actualizar la plataforma.

#### Scenario: Gestión
- **WHEN** se gestionan productos o patrones
- **THEN** los cambios y las exportaciones reflejan los registros vigentes de la empresa activa.

#### Scenario: Categorías
- **WHEN** se intenta cambiar el estado de una categoría
- **THEN** se exige la empresa, entorno y permiso de actualización correspondientes.

#### Scenario: Configuración
- **WHEN** se envía una configuración no autorizada o inválida
- **THEN** no se persisten cambios ni se crean ajustes por efecto de la denegación.

#### Scenario: Catálogo
- **WHEN** se consulta un artículo de otra empresa
- **THEN** solo la política externa puede conceder lectura de artículos públicos, activos y en venta.

#### Scenario: Filtrado numérico
- **WHEN** se filtra la vista previa de un patrón por dígitos
- **THEN** tanto la búsqueda con ceros como la búsqueda literal quedan limitadas a la empresa activa.

#### Scenario: Lectura de configuración
- **WHEN** un administrador dispone del permiso de consulta de configuración y del módulo correspondiente
- **THEN** puede abrir la configuración de su empresa y los cambios válidos se reflejan en su sesión.

#### Scenario: Guardado autorizado
- **WHEN** se envía PUT products.update con permiso products.update
- **THEN** solo se modifican los campos presentes de la ficha de la empresa activa, sin sobrescribir los de otras pestañas. Se valida la referencia manual dentro de la empresa.

#### Scenario: Vista rápida interna
- **WHEN** se solicita el detalle interno desde el listado
- **THEN** se exige products.index y empresa activa dentro del módulo de productos. La política externa permanece sin cambios.

#### Scenario: Categorías por entorno
- **WHEN** se navega por el árbol o se modifica una categoría
- **THEN** se respeta el módulo asociado al entorno, la empresa activa y los permisos de categoría.

#### Scenario: Campos de la pestaña de datos
- **WHEN** se modifica la referencia manual de un artículo inactivo
- **THEN** la referencia se guarda por separado, sin cambiar nombre ni estado. Centro de coste y patrón permanecen visibles y deshabilitados, sin nuevas columnas.

#### Scenario: Jerarquía y entradas inválidas
- **WHEN** se propone mover una categoría bajo sí misma o un descendiente o se envía un patrón mal formado
- **THEN** se rechaza la operación sin corromper la jerarquía ni crear patrones inválidos.
