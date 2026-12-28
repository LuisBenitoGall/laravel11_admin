## ADDED Requirements

### Requirement: Respuesta de índices incompletos
El CRM SHALL conservar los controles originales y devolver 501 en los nueve índices incompletos tras superar dichos controles.

#### Scenario: Sin permiso
- **WHEN** el actor tiene contexto y módulo válidos pero carece del permiso de la ruta
- **THEN** recibe 403 antes del aviso

#### Scenario: Permiso válido
- **WHEN** el usuario autorizado abre uno de los índices o solicita JSON
- **THEN** recibe 501 con aviso traducido sin ejecutar la consulta ni exponer errores internos

#### Scenario: Super Admin
- **WHEN** Super Admin accede con contexto válido por Inertia
- **THEN** recibe la página de aviso con estado 501

#### Scenario: Módulo contable ausente
- **WHEN** un usuario ordinario con permiso solicita efectos o facturas sin el módulo
- **THEN** se mantiene la redirección original al panel
