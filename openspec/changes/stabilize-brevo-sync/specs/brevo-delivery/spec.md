## ADDED Requirements

### Requirement: Consentimiento durante la sincronización
El servicio SHALL comprobar la elegibilidad actual y conservar el maestro local.

#### Scenario: Consentimiento retirado
- **WHEN** la persona ya no admite correos
- **THEN** se omite su alta o actualización y solo se retira de la lista remota actual si estaba presente y la lectura fue completa

### Requirement: Ejecución aislada
La exportación SHALL tener reserva superior al tiempo máximo, un intento y recuperación manual.

#### Scenario: Preparación fallida
- **WHEN** la carpeta o lista no queda preparada
- **THEN** se conserva error sin sincronizar miembros ni publicar éxito y se permite reintento manual

#### Scenario: Despacho
- **WHEN** se solicita exportación autorizada
- **THEN** se utiliza una cola dedicada y una petición repetida en estado pendiente no duplica el trabajo

#### Scenario: Cola indisponible
- **WHEN** el despacho falla
- **THEN** la lista no queda bloqueada en estado pendiente sin trabajo
