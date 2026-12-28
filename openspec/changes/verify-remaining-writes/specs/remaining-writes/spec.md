## ADDED Requirements
### Requirement: Miembros desde contactos
El CRM SHALL conservar el alcance de la lista y los vetos de marketing.
#### Scenario: Selección mixta
- **WHEN** se envían usuarios globales existentes con distinto estado o consentimiento
- **THEN** solo se incorporan los elegibles nuevos, con autor y contador correctos, sin envíos ni duplicados.
#### Scenario: Empresa distinta
- **WHEN** se solicita una lista ajena incluso como Super Admin
- **THEN** se deniega sin cambios hasta seleccionar su empresa.
#### Scenario: Validación y reversión
- **WHEN** faltan identificadores, se repiten, no existen o falla la escritura
- **THEN** no quedan vínculos ni recuentos parciales.
### Requirement: Reenvío de verificación
El CRM SHALL conservar la verificación de correo de la cuenta autenticada.
#### Scenario: Destinatario
- **WHEN** se solicita el reenvío
- **THEN** solo se notifica a la cuenta autenticada pendiente y una cuenta ya verificada se redirige sin envío.
#### Scenario: Frecuencia
- **WHEN** la misma cuenta supera seis solicitudes en un minuto
- **THEN** se devuelve 429 sin envío adicional y el reenvío vuelve a funcionar al vencer el plazo.
