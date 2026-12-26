## Context
La clausura utiliza una variable de petición que no captura cuando la cuenta no se marca como principal.
## Goals / Non-Goals
Conservar la intención del formulario sin cambiar cómo se calcula el IBAN.
## Decisions
Comprobar la presencia de featured en los valores validados. Conservar la transacción.
## Risks / Trade-offs
Probar cuenta principal en dos empresas y valores omitido, verdadero y falso.
## Migration Plan
Sin migraciones. Revertir controlador y prueba juntos si se detecta regresión.
