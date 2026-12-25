## ADDED Requirements

### Requirement: Campañas y listas del panel
El panel SHALL mantener el aislamiento de empresa en operaciones de marketing y respetar los permisos y el veto de correo.

#### Scenario: Gestión de campañas
- **WHEN** se crea o actualiza una campaña
- **THEN** el responsable y centro de coste pertenecen a la empresa activa y no se cambia la empresa desde el formulario.

#### Scenario: Asociaciones
- **WHEN** se buscan, vinculan, desvinculan y vuelven a vincular listas
- **THEN** solo se manejan listas propias y no se duplican asociaciones.

#### Scenario: Listas y miembros
- **WHEN** se gestionan listas y se agregan miembros
- **THEN** las bajas y duplicados se respetan y se excluye a quienes no aceptan correo.

#### Scenario: Exportación
- **WHEN** se solicita exportar una lista
- **THEN** solo se encola la lista autorizada de la empresa activa y no se duplican trabajos pendientes.

#### Scenario: Contratos existentes
- **WHEN** se buscan participantes o se consultan rutas auxiliares
- **THEN** se conserva el maestro global de usuarios y los permisos existentes. No se habilita marketing-campaigns.show.

#### Scenario: Recuento
- **WHEN** se elimina un vínculo de miembro
- **THEN** el total persistido refleja los vínculos vigentes de la lista.

#### Scenario: Filas de miembros
- **WHEN** un participante global pertenece a más de una empresa
- **THEN** la vista y exportación muestran una sola fila por vínculo, con cuentas y afiliación de la empresa activa en MySQL y SQLite.

#### Scenario: Responsable desvinculado
- **WHEN** la relación del responsable con la empresa se ha dado de baja
- **THEN** el selector y la validación descartan ese vínculo aunque siga como usuario global.
