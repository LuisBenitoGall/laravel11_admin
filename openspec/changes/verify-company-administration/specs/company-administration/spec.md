## ADDED Requirements
### Requirement: Administración de empresas
El CRM SHALL distinguir los planes globales de los vínculos locales y conservar los permisos aplicables.
#### Scenario: Listado y sectores
- **WHEN** se consulta el listado de empresas o una categoría sectorial
- **THEN** se respetan las vinculaciones del usuario y el ámbito de la categoría.
#### Scenario: Planes y cuentas
- **WHEN** se cambia de empresa activa
- **THEN** se mantiene el catálogo de planes y solo se muestran cuentas de la empresa seleccionada.
#### Scenario: Módulos
- **WHEN** se modifica un módulo ofrecido por la pantalla con permiso suficiente
- **THEN** solo cambia el vínculo de la empresa activa y se actualiza la sesión.
#### Scenario: Denegación
- **WHEN** falta el permiso requerido
- **THEN** se conservan registros y archivos.
#### Scenario: Cuenta CRM incoherente
- **WHEN** la categoría y el vínculo son locales pero la cuenta CRM pertenece a otra empresa
- **THEN** la consulta excluye la cuenta ajena y conserva las cuentas locales.
#### Scenario: Alta de empresa
- **WHEN** se envía un alta con companies.create
- **THEN** se exige plan activo antes de escribir, se usa la tarifa de free por defecto o cero en selección explícita y se guardan juntos empresa, cuenta, sede y vínculo opcional.
#### Scenario: Baja, estado y logo
- **WHEN** se solicita cambiar estado, eliminar empresa o retirar logo
- **THEN** solo se admite la empresa activa incluso para Super Admin y se mantiene el cierre de sesión si deja de estar disponible.
#### Scenario: Cancelación
- **WHEN** se cancela una cuenta local con permiso
- **THEN** se conserva el registro con estado 2 y fecha final de hoy, sin sobrescribirla en reintentos.
#### Scenario: Planes históricos
- **WHEN** se elimina un plan global
- **THEN** las cuentas siguen mostrando el nombre y se conservan las reservas de nombre y slug en altas y ediciones.
