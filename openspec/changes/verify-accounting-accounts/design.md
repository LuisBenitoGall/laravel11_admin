## Context
El alta manual consulta una variable indefinida y la actualización intenta leer un nombre sin reglas de validación.
## Decisions
Usar pruebas HTTP con dos empresas sintéticas. Comprobar persistencia y rechazos con y sin permisos, incluido Super Admin. Comprobar usos por empresa, tipo y lado. Separar los tipos contables globales del plan de cada empresa.
## Risks
Las restricciones de usos y códigos pueden variar entre motores. Repetir en SQLite y MySQL desechables.
## Correcciones acordadas
El alta manual usa la empresa activa para comprobar duplicados. La edición solo acepta nombre obligatorio y estado booleano opcional. Se normalizan true y false enviados como texto por FormData antes de validar. El estado omitido permanece intacto.
## Integridad
Los perfiles comerciales vinculan CrmAccount y solo admiten registros locales sin baja lógica. En IVA se filtra también la cuenta vinculada. No se corrigen ni eliminan usos históricos incoherentes.
