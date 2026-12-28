## Context
El selector usa users.id. El maestro de usuarios es global y las listas pertenecen a la empresa activa. Se conservan las decisiones de verify-marketing-campaigns. El reenvío usa la cuenta autenticada y throttle:6,1.
## Decisions
Usar dos empresas, permisos ordinarios y Super Admin. Comprobar vínculos y contador, simular una excepción tras insertar y verificar la reversión. Interceptar notificaciones, correo, HTTP y colas. Avanzar el reloj de prueba sin esperas reales.
## Risks
Las respuestas de redirección no demuestran por sí mismas el efecto. Verificar destinatarios y registros. No contactar con Brevo ni entregar mensajes.
