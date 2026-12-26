## ADDED Requirements
### Requirement: Cuenta y empresa activa
El CRM SHALL aislar las cuentas y sus contactos por empresa activa incluso para Super Admin.
#### Scenario: Gestión autorizada
- **WHEN** se crea, consulta, actualiza o elimina una cuenta local con permisos suficientes
- **THEN** se conserva la ficha maestra y la baja desvincula los contactos locales sin eliminarlos.
#### Scenario: Datos vinculados
- **WHEN** la ficha o la exportación obtiene los contactos de una cuenta
- **THEN** solo devuelve contactos de su empresa y de la cuenta seleccionada.
#### Scenario: Edición con maestro ausente
- **WHEN** se abre la edición de una cuenta local sin maestro o con maestro de baja
- **THEN** se mantiene la creación o restauración existente.
#### Scenario: Acceso denegado
- **WHEN** falta el permiso general exigido o la cuenta es ajena
- **THEN** se impide la operación según los contratos vigentes.
### Requirement: Conversión comercial
El servidor SHALL comprobar la coincidencia entre la cuenta de la URL y la del cuerpo antes de crear relaciones.
#### Scenario: Identificadores discordantes
- **WHEN** falta el identificador del cuerpo o designa otra cuenta
- **THEN** se rechaza la petición sin crear vínculos.
#### Scenario: Conversión válida
- **WHEN** se convierte en cliente, proveedor o ambos con identificadores coincidentes
- **THEN** se conserva el sentido de cada relación y repetir el envío no duplica el vínculo activo.
