## ADDED Requirements

### Requirement: Selección de empresa
El selector heredado SHALL conservar sus permisos sin cambiar el contexto por GET.

#### Scenario: Selección por enlace
- **WHEN** una petición autorizada alcanza companies.select-get
- **THEN** devuelve 405 con Allow POST sin modificar empresa, ajustes ni módulos

### Requirement: Ficha compartida
La escritura vinculada SHALL comprobar la política de actualización además de los requisitos de la empresa.

#### Scenario: Actualización propia
- **WHEN** llega crm_account_id y solo existe permiso propio de actualización CRM
- **THEN** únicamente se permite una cuenta de la empresa activa vinculada a la ficha y cuyo titular persistido es el actor

### Requirement: Destinos de categorías
El controlador SHALL verificar la pareja de tipo y entorno y el vínculo local para todo destino de consulta, asignación o retirada.

#### Scenario: Lote mixto
- **WHEN** hay un destino ajeno, inexistente o no autorizado
- **THEN** se rechaza toda la operación sin altas ni retiradas incluso para Super Admin

#### Scenario: Vínculos vigentes
- **WHEN** se consulta o modifica un vínculo de categoría
- **THEN** Company/sectors admite la empresa activa o una empresa activa relacionada mediante cliente, proveedor o cuenta CRM local activa y User/users admite miembros o contactos CRM locales activos, excluyendo bajas e inactivos

#### Scenario: Categorías mixtas
- **WHEN** todos los destinos son válidos y hay categorías de distintos ámbitos
- **THEN** se conserva la aplicación parcial de categorías válidas y el tratamiento previo de inactivas sin añadir permisos específicos
