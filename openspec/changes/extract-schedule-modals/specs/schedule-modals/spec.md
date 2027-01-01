## ADDED Requirements
### Requirement: Menú y formularios de agenda
La página SHALL mantener el contrato de modules/schedule y schedule-calendar-rules.
#### Scenario: Acciones de menú
- **WHEN** se presentan agendas propias, editables y de lectura
- **THEN** se respetan las capacidades de edición y gestión de autorizaciones, y el permiso de baja junto con la propiedad.
#### Scenario: Guardar y cancelar
- **WHEN** se cancela un formulario
- **THEN** se cierra sin enviar cambios.
- **WHEN** se guarda una agenda o un evento
- **THEN** se recargan solo las agendas o los eventos del rango actual respectivamente sin perder la vista.
### Requirement: Contexto y fechas
Los formularios SHALL mantener el intervalo elegido y aislar su estado por empresa y usuario.
#### Scenario: Selección en FullCalendar
- **WHEN** se marca una franja horaria válida
- **THEN** el alta se inicializa con el inicio y fin seleccionados y se mantienen las validaciones de fecha y duración.
#### Scenario: Día completo
- **WHEN** se seleccionan o editan los días 10 a 12
- **THEN** se muestran 10 y 12 y se envían las fechas locales 10 y 13 con fin exclusivo, también para un solo día.
#### Scenario: Cambio de contexto
- **WHEN** cambia la empresa o el usuario
- **THEN** se cierran y limpian los tres formularios locales sin modificar el modal de Google.
#### Scenario: Usuarios autorizados
- **WHEN** se confirma el guardado
- **THEN** se cierra el modal correcto y se recargan las agendas, mientras que un fallo conserva el formulario abierto.
