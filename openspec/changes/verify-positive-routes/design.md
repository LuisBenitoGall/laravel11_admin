## Context
Los casos previos cubren ciclos, padres ajenos y referencias de otras empresas. La simulación global de eventos oculta RequestHandled para el correo verificado.

## Decisions
Usar los controladores reales y registros sintéticos de dos empresas. Verificar respuestas Inertia y cambios persistidos. Simular Verified de forma selectiva y mantener el observador HTTP. Usar enlaces temporales firmados por Laravel y correo simulado.

## Risks
Un código 2xx o una redirección aislada no acreditan el resultado. Contrastar propiedades, rama de categorías, estados, evento e identidad en base de datos. No confundir cobertura HTTP con pruebas visuales.
