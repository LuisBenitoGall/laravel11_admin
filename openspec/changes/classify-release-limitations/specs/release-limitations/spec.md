## ADDED Requirements
### Requirement: Inventario de limitaciones
El informe SHALL separar rutas no implementadas y avisos 501 y documentar los accesos detectados.
#### Scenario: Inventario de la candidata
- **WHEN** se comparan las rutas con la base de aceptación
- **THEN** se identifica cada diferencia y se mantiene cada limitación fuera del recuento funcional
#### Scenario: Acciones condicionadas
- **WHEN** se revisan menús y acciones de escritura
- **THEN** se distinguen permisos, enlaces generados y referencias sin ejecución sin activar las operaciones
