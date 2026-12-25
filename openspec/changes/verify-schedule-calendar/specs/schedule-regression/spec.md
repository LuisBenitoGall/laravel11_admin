## ADDED Requirements

### Requirement: Calendarios por empresa
El panel SHALL aplicar las reglas de la agenda seleccionada y aislar cada integración por usuario y empresa.

#### Scenario: Compartición
- **WHEN** el propietario modifica los usuarios autorizados
- **THEN** solo puede incorporar vínculos vigentes de la empresa y puede retirar el último acceso mediante una lista vacía explícita.

#### Scenario: Permisos y eventos
- **WHEN** se consulta o escribe un evento
- **THEN** se usan permisos schedule-events.*, se respeta la agenda visible y el lector no escribe. Se mantienen fechas y duración.

#### Scenario: Integraciones
- **WHEN** se consulta o desconecta una cuenta
- **THEN** solo se afecta a la integración del usuario y empresa actuales. La desconexión repetida es válida.

#### Scenario: Sincronización
- **WHEN** se sincronizan calendarios vinculados
- **THEN** solo se procesan agendas propias o con rol editor y la última modificación gana sin sobrescribir otras agendas.

#### Scenario: Sincronización incompleta
- **WHEN** un identificador pertenece a otra agenda o no se puede sincronizar un calendario
- **THEN** se omite la operación incompatible, se avisa al usuario y no se adelanta la fecha de última sincronización completa.

#### Scenario: Retorno de Google
- **WHEN** la empresa o el usuario cambia durante la conexión
- **THEN** el retorno no crea ni actualiza una integración en otro contexto. La renovación solo reutiliza credenciales de la misma cuenta Google.

#### Scenario: Calendario desvinculado
- **WHEN** se elimina un evento cuya agenda ya no apunta al calendario de origen
- **THEN** la baja local no realiza escrituras en el antiguo calendario.
