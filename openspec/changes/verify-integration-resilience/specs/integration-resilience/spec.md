## ADDED Requirements

### Requirement: Recuperación aislada
La aceptación SHALL comprobar reejecución y estado final sin efectos externos.

#### Scenario: Conversión interrumpida
- **WHEN** falta el original o se interrumpe el procesamiento tras una variante
- **THEN** se comprueba la recuperación sin duplicar registros y la integridad de las imágenes

#### Scenario: Sincronización parcial
- **WHEN** falla una operación remota simulada y se repite el trabajo
- **THEN** se verifican estados, llamadas y pertenencias sin duplicar contactos

#### Scenario: Fallo terminal
- **WHEN** se comunica el fallo definitivo al trabajo de Brevo
- **THEN** se distingue el estado pendiente de un resultado ya resuelto

#### Scenario: Proveedor de identidad no disponible
- **WHEN** la verificación estricta devuelve puntuación baja o 503
- **THEN** se rechaza la sesión antes del segundo factor

#### Scenario: Renovación de agenda
- **WHEN** caduca la autorización y la primera renovación falla
- **THEN** se conserva la integración y se reutiliza la renovación posterior sin alterar otra cuenta
