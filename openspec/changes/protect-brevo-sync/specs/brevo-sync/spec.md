## ADDED Requirements

### Requirement: Lectura completa antes de escribir contactos
El servicio SHALL detener la sincronización de miembros si falla cualquier página de contactos remotos.

#### Scenario: Primera página fallida
- **WHEN** la lectura falla por transporte, respuesta HTTP o colección ilegible
- **THEN** la lista registra error sin altas, actualizaciones ni bajas de miembros ni nueva fecha de éxito

#### Scenario: Fallo posterior
- **WHEN** una página completa contiene correos a retirar y falla la siguiente
- **THEN** se descarta la lectura parcial y no se modifica ningún miembro remoto

#### Scenario: Lectura válida
- **WHEN** se recibe una colección válida incluso vacía
- **THEN** se mantiene la comparación y sincronización habitual

### Requirement: Caracterización del consentimiento
La fase SHALL conservar y documentar la distinción entre admisión a la lista y exportación.

#### Scenario: Retirada tras el alta
- **WHEN** el usuario y el vínculo siguen activos con correo pero se retira accept_emails
- **THEN** la sincronización actual sigue incluyendo el contacto y mantiene el vínculo local
