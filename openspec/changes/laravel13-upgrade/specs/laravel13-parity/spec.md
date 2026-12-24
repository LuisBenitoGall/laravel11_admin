## ADDED Requirements

### Requirement: Laravel 13 y PHPUnit 12
El CRM SHALL conservar los contratos funcionales y visuales de refactor-laravel13-php84 al actualizar la plataforma.

#### Scenario: Autenticación
- **WHEN** se accede al panel con una cuenta de prueba
- **THEN** se mantienen sesión, verificación y acceso limitado a la empresa activa

#### Scenario: Integridad
- **WHEN** se repiten las pruebas con datos sintéticos
- **THEN** no hay errores ni cambios sin explicar en ambos motores

### Requirement: Nombres de ruta y protección de peticiones
Las rutas SHALL conservar sus métodos, URL y destinos públicos al compilar la caché. Los nombres secundarios duplicados se diferencian con autorización del responsable.

#### Scenario: Selección de empresa y firma de usuario
- **WHEN** se resuelve la selección en formulario y por POST, o la eliminación de firma personal y por vínculo
- **THEN** cada destino recibe un nombre inequívoco y se conservan los nombres empleados por los componentes React

#### Scenario: Protección de solicitudes
- **WHEN** se aplica la configuración de Laravel 13
- **THEN** se mantiene la lista de excepciones de la versión anterior sin añadir rutas
