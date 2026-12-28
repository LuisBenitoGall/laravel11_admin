## ADDED Requirements

### Requirement: Caracterización de los vínculos actuales
La fase 11.3 SHALL verificar el comportamiento existente de los vínculos de categorías sin introducir permisos ni restricciones de destino.

#### Scenario: Tipo libre sin permisos específicos
- **WHEN** un usuario autenticado en la empresa activa sin permisos de ficha asigna una categoría local a un tipo sintético
- **THEN** puede consultar y retirar el vínculo local sin resolver una clase de destino

#### Scenario: Lote con identificador inexistente
- **WHEN** se envían juntos un identificador existente y otro inexistente con una categoría local activa
- **THEN** se documenta y prueba que ambos vínculos se crean y se pueden retirar sin rechazo del lote

#### Scenario: Contexto de empresa y categorías mixtas
- **WHEN** cambia la empresa activa o se mezclan categorías locales válidas con ajenas o inactivas
- **THEN** se mantienen el aislamiento de vínculos y el procesamiento parcial por categoría
