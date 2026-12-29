## Context
La fase 11.5 conservaba miembros sin consentimiento. En 13.1 se exige retirarlos solo de la lista sincronizada y mantener el veto de escritura si la lectura es incompleta.

## Decisions
Usar canReceiveMarketingEmails al construir el conjunto local. Separar preparación y resultado de miembros. Mantener pending durante el trabajo y un solo intento. Cola database brevo en la tabla jobs de la aplicación con reserva de 3900 segundos frente al máximo de 3600. Registrar el despacho junto al cambio de estado en la misma transacción.

## Risks
Un consumidor dedicado es imprescindible. No reiniciar trabajos antiguos ni enviar pruebas reales. La foto de consentimiento corresponde a cada ejecución, sin sincronización instantánea con Brevo.
