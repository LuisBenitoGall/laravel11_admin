## ADDED Requirements

### Requirement: Ventas del CRM
El panel SHALL preservar la empresa activa y los contratos comerciales de contactos, leads y oportunidades.

#### Scenario: Contactos y leads
- **WHEN** se consulta el listado o exportación
- **THEN** solo se presentan cuentas de la empresa activa y el subconjunto de leads se limita a clp. Se mantiene la diferencia de permisos entre pantalla y exportación.

#### Scenario: Creación de listas
- **WHEN** se crea una lista desde contactos o leads filtrados
- **THEN** se vuelve a la misma pantalla con los filtros y la nueva lista de la empresa activa.

#### Scenario: Alta y cambios
- **WHEN** se guarda una oportunidad
- **THEN** se admite un usuario existente del maestro global, se valida la cuenta en la empresa activa y se preserva el contacto al editar.

#### Scenario: Vista rápida
- **WHEN** se consulta crm-opportunities.show
- **THEN** se exige crm-opportunities.index y empresa activa, con acción de edición solo si se permite.

#### Scenario: Exportación y bajas
- **WHEN** se filtra o elimina una oportunidad
- **THEN** listado y exportación muestran los datos vigentes de la empresa y las bajas no eliminan contactos ni cuentas.
