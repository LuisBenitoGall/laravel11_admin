## ADDED Requirements

### Requirement: Ejecución PHP 8.4
El código mantenido por el proyecto SHALL superar la comprobación sintáctica de PHP 8.4 sin avisos de firmas obsoletas.

#### Scenario: Análisis de archivos
- **WHEN** se valida el código PHP con todos los avisos activos
- **THEN** los archivos de aplicación, configuración, migraciones y pruebas son válidos

#### Scenario: Descubrimiento de pruebas
- **WHEN** se sustituyen anotaciones por atributos
- **THEN** se descubren los mismos casos y se conservan las aserciones
