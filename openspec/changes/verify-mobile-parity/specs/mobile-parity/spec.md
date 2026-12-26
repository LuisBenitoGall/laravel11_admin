## ADDED Requirements
### Requirement: Comparación móvil
La comprobación SHALL distinguir cambios entre versiones de diferencias entre cargas de una misma versión.
#### Scenario: Carga directa
- **WHEN** se abre cada pantalla en español e inglés con ventana móvil
- **THEN** se registran errores, dimensiones y diferencias de píxeles sin ocultar zonas.
#### Scenario: Repetición
- **WHEN** se repite la carga en cada versión
- **THEN** se informa de la estabilidad y se separan problemas heredados de regresiones.
