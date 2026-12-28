## ADDED Requirements
### Requirement: Baja de miembros de la empresa activa
El CRM SHALL requerir users.destroy y pertenencia vigente de la persona a la empresa activa incluso para Super Admin.
#### Scenario: Miembro compartido
- **WHEN** hay un vínculo o contacto CRM vigente en otra empresa
- **THEN** se dan de baja únicamente los vínculos y contactos CRM de la empresa activa, conservando el usuario, sus credenciales y los datos ajenos.
#### Scenario: Miembro exclusivo
- **WHEN** no hay vínculos ni contactos vigentes en otra empresa
- **THEN** se mantiene la baja lógica de la cuenta y sus contactos locales.
#### Scenario: Protecciones
- **WHEN** el actor carece de permiso, no hay vínculo local vigente, se apunta al propio actor o a un Super Admin
- **THEN** se rechaza la petición sin alterar datos.
#### Scenario: Integridad
- **WHEN** una baja falla parcialmente o se repite
- **THEN** la transacción evita cambios parciales y el reintento no afecta a otra empresa.
#### Scenario: Directorio
- **WHEN** se consulta el listado o exportación tras la baja
- **THEN** se excluye al miembro retirado de la empresa activa sin perder las demás pertenencias.
### Requirement: Baja desde CRM
El listado SHALL utilizar crm-contacts.destroy y el identificador local de contacto sin dar de baja al usuario global.
#### Scenario: Contacto local
- **WHEN** se actúa desde contactos o leads
- **THEN** se utiliza la relación CRM de la empresa activa y se conservan el ID global de la fila y el usuario.
#### Scenario: Selección ambigua
- **WHEN** la fila representa varias relaciones locales o carece de ID de contacto válido
- **THEN** la acción de la fila queda deshabilitada y la ficha específica sigue operativa.
#### Scenario: Desvinculación de cuenta
- **WHEN** el contacto seleccionado tiene cuenta CRM
- **THEN** se quita solo su crm_account_id y se conserva la pertenencia a la empresa vinculada. Sin cuenta se mantiene la baja lógica del contacto.
#### Scenario: Retorno al listado
- **WHEN** se completa users.destroy
- **THEN** se vuelve a users.index conservando los filtros y página de origen del listado.
#### Scenario: Vínculos retirados
- **WHEN** se consulta la ficha comercial tras una desvinculación
- **THEN** el listado de miembros ignora relaciones con baja lógica.
