## ADDED Requirements

### Requirement: Titularidad por operación
El CRM SHALL exigir empresa activa y permiso general de la operación o su variante .own con owner_id del actor.

#### Scenario: Titular local
- **WHEN** el titular tiene update.own o destroy.own
- **THEN** puede ejecutar la operación correspondiente y su control refleja ese permiso

#### Scenario: Cuenta ajena o sin titular
- **WHEN** el actor solo tiene .own y no es titular aunque sea creador
- **THEN** el servidor deniega sin cambios incluso si el cuerpo suplanta al titular

#### Scenario: Permiso general
- **WHEN** existe permiso general de actualización o baja
- **THEN** se admite esa operación para cualquier titular local y se rechaza otra empresa incluso para Super Admin

### Requirement: Conservar accesos relacionados
El CRM SHALL mantener crm-accounts.edit para abrir la ficha, consultar contactos y cambiar estado, y conservar el acceso actual de conversión.

#### Scenario: Edición restringida
- **WHEN** falta edit
- **THEN** se rechaza antes de crear o restaurar la empresa vinculada y se impiden consultas de contactos y cambios de estado

#### Scenario: Edición autorizada
- **WHEN** se abre una ficha local con edit
- **THEN** se crea o restaura la empresa vinculada si procede sin conceder PUT ni DELETE

#### Scenario: Conversión local
- **WHEN** coinciden la cuenta local de la URL y el cuerpo con destino válido
- **THEN** se conserva la conversión sin exigir permisos adicionales de cliente o proveedor

#### Scenario: Sincronización desde empresa
- **WHEN** companies.update recibe una cuenta CRM vinculada
- **THEN** conserva las comprobaciones propias de empresa y vínculo sin añadir un permiso CRM de actualización
