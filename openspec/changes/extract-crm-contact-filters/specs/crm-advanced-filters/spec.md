## ADDED Requirements
### Requirement: Equivalencia de los filtros avanzados del CRM
El servicio SHALL conservar las reglas y opciones del listado de contactos y leads y su aplicación en la exportación.
#### Scenario: Configuración visual
- **WHEN** se abre el listado o el constructor
- **THEN** se conservan los nueve controles, traducciones y claves de ubicación y solo se ofrecen centros activos de la empresa actual en orden de nombre
#### Scenario: Filtros combinados
- **WHEN** se aplican campos personales, rangos, dirección y datos comerciales
- **THEN** las doce definiciones mantienen sus reglas, parámetros y semántica y se ignoran claves desconocidas
#### Scenario: Empresa y selección
- **WHEN** se filtran contactos o leads al construir una lista
- **THEN** se mantiene el modo de selección, la consulta y la exportación respetan la empresa activa y los vínculos ajenos no aportan coincidencias
