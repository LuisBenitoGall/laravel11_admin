## ADDED Requirements
### Requirement: Maestros compartidos
El CRM SHALL conservar los cuatro catálogos globales sujetos a los controles de acceso actuales.
#### Scenario: Flujo autorizado
- **WHEN** se crea y edita una entrada con autorización
- **THEN** la consulta y exportación filtrada reflejan el registro compartido y se conservan los campos de cada maestro.
#### Scenario: Operación no autorizada
- **WHEN** falta el módulo o un permiso exigido
- **THEN** se impide la escritura sin alterar el catálogo.
#### Scenario: Datos inválidos
- **WHEN** se incumplen reglas de alta o edición
- **THEN** se devuelven errores sin persistir el cambio.
#### Scenario: Estado y baja
- **WHEN** se alterna el estado y se elimina un banco, moneda o tipo de IVA
- **THEN** se conserva la baja lógica y el registro deja de estar disponible.
#### Scenario: Jerarquía contable
- **WHEN** se consulta el selector AJAX para un padre
- **THEN** se devuelven únicamente sus hijos ordenados por código.
#### Scenario: Divisa no disponible
- **WHEN** se cambia el estado de una divisa ausente o eliminada
- **THEN** se devuelve 404 sin escritura.
#### Scenario: Modo contable
- **WHEN** se crea un tipo contable
- **THEN** solo se admite modo a, p, g o vacío.
#### Scenario: Modo histórico desconocido
- **WHEN** se consulta el listado, la exportación o la edición
- **THEN** un modo desconocido se presenta sin etiqueta y no se modifica el dato original.
