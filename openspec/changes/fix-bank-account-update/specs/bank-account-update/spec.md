## ADDED Requirements
### Requirement: Cuenta bancaria principal
La actualización SHALL respetar la selección de cuenta principal dentro de la empresa activa.
#### Scenario: Selección omitida
- **WHEN** se modifica una cuenta principal sin enviar featured
- **THEN** la actualización se guarda conservando su condición de principal.
#### Scenario: Desactivación explícita
- **WHEN** se envía featured en falso
- **THEN** se guarda la cuenta sin marcarla como principal y no cambia la otra empresa.
