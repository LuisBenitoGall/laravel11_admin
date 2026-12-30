## ADDED Requirements
### Requirement: Control de la candidata
El ensayo SHALL identificar revisión, bloqueos, dependencias, destino, aislamiento, controles y límites.
#### Scenario: Preparación de la entrega
- **WHEN** se prepara la candidata en un directorio nuevo
- **THEN** se verifican dependencias y artefactos sin modificar los bloqueos
#### Scenario: Infraestructura sin identificar
- **WHEN** no se conoce de forma inequívoca el destino autorizado
- **THEN** no se conmuta infraestructura ni se declara aprobada la preproducción

#### Scenario: Cambio y vuelta privados
- **WHEN** se conmuta de 385f0553 a efe07018 y se vuelve al destino previo en local
- **THEN** se mide la recuperación sin umbral y se comprueban acceso, datos sintéticos, aislamiento y archivos antes y después sin restauración automática
