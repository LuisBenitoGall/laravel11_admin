## ADDED Requirements

### Requirement: Protección de la selección de empresa
El POST companies.select SHALL aplicar la protección estándar de Laravel antes de cambiar la sesión.

#### Scenario: Sin origen verificado y token ausente o incorrecto
- **WHEN** se solicita otra empresa sin aportar una prueba válida
- **THEN** se devuelve 419 y permanece activa la primera empresa

#### Scenario: Selección autorizada
- **WHEN** se recibe una petición protegida para una empresa activa vinculada
- **THEN** se mantiene el cambio de empresa y la actualización de módulos y configuración

#### Scenario: Empresa sin vínculo
- **WHEN** la petición contiene token válido pero la empresa es ajena
- **THEN** se deniega el cambio sin modificar la empresa activa
