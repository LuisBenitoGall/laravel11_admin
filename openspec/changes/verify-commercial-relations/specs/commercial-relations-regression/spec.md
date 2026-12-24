## ADDED Requirements

### Requirement: Clientes, proveedores y contactos
El CRM SHALL conservar los contratos funcionales y visuales de refactor-laravel13-php84 al actualizar la plataforma.

#### Scenario: Edición
- **WHEN** se accede a una empresa desde la ficha de cliente o proveedor
- **THEN** debe existir un vínculo no eliminado en la dirección solicitada y los cambios se guardan mediante companies.update.

#### Scenario: Aislamiento
- **WHEN** se solicita una modificación o baja de un vínculo ajeno o de sentido inverso
- **THEN** la solicitud se rechaza sin modificar datos.

#### Scenario: Listados
- **WHEN** se repite la vinculación o se retira una relación
- **THEN** no se duplica y la exportación refleja los vínculos vigentes de la empresa activa.

#### Scenario: Contactos
- **WHEN** se gestionan contactos o se importan coincidencias
- **THEN** se respeta la identidad y el ámbito empresarial conforme a las especificaciones de contactos.

#### Scenario: Formulario compartido
- **WHEN** el formulario serializa false como texto para indicar que no hay cuenta CRM
- **THEN** se guarda solo la ficha autorizada y ninguna cuenta ajena se modifica.

#### Scenario: Cuenta vinculada
- **WHEN** se envía un identificador de cuenta CRM
- **THEN** debe corresponder a la empresa activa y a la ficha vinculada antes de guardar nada.

#### Scenario: Baja de contacto
- **WHEN** se elimina un contacto sin cuenta y se repite la exportación
- **THEN** desaparece de los resultados sin eliminar la identidad del usuario.

#### Scenario: Alta o vinculación de contacto
- **WHEN** se vincula una identidad nueva o existente a una cuenta CRM
- **THEN** la cuenta debe pertenecer a la empresa activa antes de crear usuarios, contactos o vinculaciones y repetir un vínculo no debe duplicarlo.

#### Scenario: Doble permiso de actualización
- **WHEN** se envía la ficha desde clientes o proveedores
- **THEN** se exigen companies.update y respectivamente customers.update o providers.update antes de escribir.

#### Scenario: Compatibilidad de altas
- **WHEN** se crea un cliente o proveedor o se vincula desde un listado
- **THEN** se conservan los requisitos de alta existentes por decisión del responsable y se documentan sus diferencias.

#### Scenario: Contacto de una contraparte
- **WHEN** se añade un contacto desde el modal de clientes o proveedores
- **THEN** se valida la dirección de la relación con la empresa activa antes de crear la identidad y su vínculo.
