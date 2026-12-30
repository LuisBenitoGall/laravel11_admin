## ADDED Requirements
### Requirement: Fondos sin recursos ausentes
La compilación SHALL conservar los selectores y el color de fondo del modal sin solicitar modal-bg.png, flags/us.svg ni sidebar/img-1.jpg a img-4.jpg.
#### Scenario: Estilos opcionales
- **WHEN** se activan los estilos del modal, la bandera y las cuatro variantes de barra
- **THEN** no se solicitan esos recursos ni se altera la geometría
### Requirement: Inventario de rutas disponible
Artisan SHALL poder enumerar las rutas antes y después de cachear sin activar la pantalla de Marketing.
#### Scenario: Marketing pendiente
- **WHEN** se inspecciona marketing.index
- **THEN** existe la clase, index sigue ausente y se mantienen URL, nombre, módulo y permiso
