## ADDED Requirements
### Requirement: Acceso móvil
El panel SHALL permitir acceder a todas las acciones autorizadas sin desplazar el documento horizontalmente.
#### Scenario: Ancho 390
- **WHEN** se abre una ficha CRM, listado o agenda de la muestra
- **THEN** las acciones superiores siguen en una fila con desplazamiento propio y los controles caben en pantalla
### Requirement: Idiomas de la muestra
La interfaz SHALL usar etiquetas en el idioma seleccionado sin alterar datos ni catálogos.
#### Scenario: Cambio de idioma
- **WHEN** se muestran las pantallas de 12.5 en español e inglés
- **THEN** las etiquetas visibles se traducen y el correo no muestra una regla de validación
