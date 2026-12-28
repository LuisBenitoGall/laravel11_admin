## Context
El maestro es global. Las filas de user_companies y crm_contacts tienen baja lógica. El selector CRM agrupa por usuario y el ID de la fila es el del usuario global, también utilizado por el constructor de listas.
## Decisions
Usar el contexto de sesión y bloquear la fila de usuario dentro de una transacción. Comprobar las relaciones vigentes directamente, incluyendo empresas inactivas, sin filtrar por disponibilidad en el selector. No usar identificadores de empresa de la petición. Comprobar el alcance antes de cualquier escritura. Separar el identificador CRM del identificador de usuario y conservar la selección de marketing.
## Risks
Las relaciones históricas no deben reactivarse. Eliminar un miembro invalida su acceso a la empresa en la siguiente petición protegida. No reutilizar resultados de exportación obsoletos. La baja exclusiva conserva el contrato de baja lógica anterior.
Se sustituye la expectativa histórica de borrar user_companies al desvincular una cuenta CRM. El contrato users-table-context-aware-delete y la decisión de 11.1 exigen conservar la relación. Solo se habilita el borrado en filas con una relación inequívoca.
Una exportación comercial con los mismos filtros seguía incluyendo un vínculo retirado. Se excluyen bajas lógicas en las uniones de la consulta vigente y se consultan ambas exportaciones directamente.
