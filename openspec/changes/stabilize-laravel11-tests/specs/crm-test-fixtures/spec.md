## ADDED Requirements

### Requirement: Datos de prueba independientes
Cada prueba SHALL crear las relaciones necesarias en su base de datos aislada.

#### Scenario: Identificadores variables
- **WHEN** el usuario de prueba tiene un identificador distinto de uno
- **THEN** sus empresas referencian un usuario válido sin depender del orden de ejecución

#### Scenario: Acceso al panel
- **WHEN** una prueba requiere acceso al panel
- **THEN** su actor dispone explícitamente de acceso, manteniendo las restricciones para usuarios no administradores

### Requirement: Contratos de registro y perfil
Las pruebas SHALL conservar las decisiones del responsable sobre las rutas de acceso.

#### Scenario: Registro
- **WHEN** se abre la pantalla de registro
- **THEN** se redirige al acceso y el POST de registro sigue disponible

#### Scenario: Perfil
- **WHEN** se consulta el perfil desde el panel
- **THEN** se redirige al editor del usuario autenticado y los métodos de actualización y eliminación del antiguo perfil siguen sin estar disponibles

### Requirement: Montaje de React
El cliente SHALL hidratar únicamente un contenedor que ya contiene la vista renderizada por el servidor.

#### Scenario: HTML sin vista SSR
- **WHEN** la aplicación recibe el contenedor inicial vacío
- **THEN** se monta la página con createRoot y no se generan errores de hidratación

#### Scenario: HTML generado por el servidor
- **WHEN** el contenedor ya contiene la vista SSR
- **THEN** se hidrata el contenido existente con hydrateRoot
