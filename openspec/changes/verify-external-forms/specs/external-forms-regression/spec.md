## ADDED Requirements

### Requirement: Recepción de WordPress
El CRM SHALL conservar los contratos de las seis entradas y procesar cada envío dentro de su empresa de destino.

#### Scenario: Contacto y newsletters
- **WHEN** se recibe un formulario de contacto o newsletter en español o inglés
- **THEN** se validan los correos con error 400, se conservan los orígenes y formatos, y se admite la compatibilidad de newsletter-form con campos anteriores.

#### Scenario: Felipao
- **WHEN** se recibe un correo en Felipao
- **THEN** se conserva el alta anónima sin crear mensaje ni imponer una nueva validación de formato.

#### Scenario: Empresa y reenvío
- **WHEN** el usuario ya existe o se repite un envío válido
- **THEN** se reutiliza el usuario global y el contacto de empresa 1, se guarda cada mensaje de contacto o newsletter y se mantiene un único vínculo con la lista de empresa 1.

#### Scenario: Lista ausente
- **WHEN** solo existe una lista homónima de otra empresa o no hay lista
- **THEN** se conserva el mensaje, se responde 200 y no se modifica ninguna lista ajena.

#### Scenario: Fallo interno
- **WHEN** ocurre una excepción de persistencia
- **THEN** se revierte el envío y newsletter-form conserva su respuesta 500 segura y su aviso opcional al administrador sin incluir datos privados.

#### Scenario: Vínculo inactivo y reintento
- **WHEN** se recibe una suscripción con vínculo inactivo o se reintenta un envío tras un fallo
- **THEN** no se reactiva un vínculo existente ni se eliminan registros previos y solo se conserva el mensaje del intento completado.
