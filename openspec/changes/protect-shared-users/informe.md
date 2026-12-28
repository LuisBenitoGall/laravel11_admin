# 11.1 · Protección de usuarios compartidos

Base adef0588 en laravel11_admin, rama refactor_laravel13. Cambio vinculado a refactor-laravel13-php84 y a la primera prioridad de audit-phase-ten. No se archiva el cambio principal.

## Comportamiento

| Contexto | Resultado |
| --- | --- |
| Usuarios, miembro compartido | Con users.destroy se retiran por baja lógica los vínculos y contactos de la empresa activa. Se conservan el usuario, sus credenciales, contactos y vínculos ajenos. El aviso confirma la desvinculación. |
| Usuarios, miembro exclusivo | Se mantiene la baja lógica del usuario y sus contactos locales. Se conserva el historial de pertenencia anterior. |
| Cuenta propia o Super Admin | 403, incluso si quien realiza la acción es Super Admin. Los controles de Usuarios y Edición no ofrecen esa baja. |
| Sin pertenencia local vigente | 404 para el actor con permiso. El ID de empresa enviado no modifica el contexto. Una relación CRM por sí sola no concede acceso a users.destroy. |
| Contactos o leads | La fila conserva el ID global para el constructor de listas y añade crm_contact_id solo si identifica una relación local inequívoca. Sin identificador válido se deshabilita la acción. La ficha específica sigue disponible. |
| Contacto con cuenta | crm-contacts.destroy retira solo crm_account_id y conserva la pertenencia a la empresa vinculada. Sin cuenta se elimina lógicamente solo el contacto. |

La cuenta se bloquea dentro de la transacción. Para determinar si se comparte se consideran las relaciones vigentes con otras empresas aunque estén inactivas. Los registros con baja lógica previa no se consideran vínculos vigentes. La siguiente petición protegida de una persona desvinculada cierra su sesión si estaba en esa empresa. No se cambia automáticamente de empresa.

La respuesta de users.destroy vuelve a users.index con los filtros y la paginación enviados por el listado. La desvinculación CRM conserva el origen del listado o la pestaña de usuarios de la cuenta. Las exportaciones de usuarios y contactos comerciales se consultan sin la caché de cinco minutos. Se excluyen relaciones retiradas en las consultas comerciales. Esto puede aumentar el coste de exportaciones repetidas.

## Pruebas y evidencias

En una copia desechable del proyecto, comprobar entorno testing, ausencia de configuración cacheada, conexión aislada, caché y sesión en memoria, correo simulado y comunicaciones externas bloqueadas. Ejecutar php vendor/bin/phpunit --filter "SharedUserDeletionTest|UsersTableContextAwareDeleteTest|UserOperationsTest|CrmContactTest" y después php vendor/bin/phpunit por motor.

- SharedUserDeletionTest incorpora 12 casos. Los primeros seis reprodujeron cinco fallos antes de corregir el controlador. Se comprobó también que una exportación comercial con los mismos filtros seguía mostrando la relación retirada antes de corregir su consulta.
- Baja compartida, contacto externo sin pertenencia, empresa inactiva, historial, sesión y protecciones verifican el alcance. Dos excepciones deliberadas provocan 500 para verificar reversión tanto de la baja exclusiva como de la desvinculación compartida.
- Los casos de directorio, fila CRM, retorno y exportación verifican permisos visibles, ambigüedad, conservación del identificador global y filtros. UserOperationsTest actualiza el destino de retorno. UsersTableContextAwareDeleteTest conserva el vínculo comercial conforme a users-table-context-aware-delete y a la decisión de 11.1.
- Selección de cuatro clases en SQLite, 32 pruebas y 360 aserciones. Suite SQLite en memoria, 427 superadas de 428 y 6146 aserciones. La excepción conocida es la prueba de notas históricas con empresa nula en ContactDataTest.
- MySQL 8.4 desechable, 428 superadas y 6166 aserciones. Se verificaron el directorio, la conexión y el cierre del servidor y puerto. Sin cambios en el inventario de 488 rutas respecto a 10.16.
- Compilación Vite de cliente y SSR en destinos aislados, 3127 y 273 módulos. Avisos de Sass obsoleto y paquetes mayores de 500 kB. Prueba aislada de componentes JSX con hooks y navegación simulados, sin navegador. Con usuario 10 y contacto 22 se comprobó que la acción CRM usa 22, la fila ambigua no ejecuta la llamada y Usuarios usa 10. Se comprobó la visibilidad de la acción de edición.
- Comprobadas sintaxis PHP, diferencias y coincidencia de los archivos modificados con la copia ensayada. No se ejecutaron pruebas visuales ni de concurrencia.

## Alcance pendiente

No se modificaron usuarios históricos, datos de producción, roles globales ni otras operaciones de administración. La vista comercial independiente User/Contacts conserva un enlace heredado GET hacia una ruta DELETE. No se habilitó ese botón. La protección de titularidad de cuentas CRM queda fuera de esta fase.
