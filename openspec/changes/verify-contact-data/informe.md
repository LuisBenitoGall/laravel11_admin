# 10.3 · Datos de contacto y notas de usuario

Base 78eee8dd de refactor_laravel13. ContactDataTest añade nueve casos con dos empresas y un usuario compartido. Se mantienen los permisos, la interfaz y el esquema vigentes. No se han creado rutas ni se ha modificado la aplicación.

## Decisiones y resultado funcional

| Datos | Escrituras | Consultas | Comprobaciones |
|---|---:|---:|---|
| Teléfonos | 5 | 1 | Validación de número, formato E.164, lectura por propietario, cambio, principal, verificación repetida sin cambiar la marca de tiempo y baja lógica |
| Correos de usuario | 3 | 1 | Normalización, rechazo de correo inválido y reasignación, lectura desde la segunda empresa, edición y eliminación |
| Direcciones | 4 | 0 | Ubicación mínima, edición, rechazo por titular incoherente, cambio de principal y baja lógica |
| Correos de empresa | 4 | 1 | Alta, edición, eliminación y selección del principal sin modificar el de la otra empresa |
| Notas de usuario | 7 | 2 | Titularidad, listado, recordatorios, edición, relevancia, fijación, archivo y eliminación. Denegación de cambios fuera de empresa |

Los datos de usuario pertenecen al maestro compartido. Las pruebas alternan el contexto de sesión de un administrador vinculado a ambas empresas. Los teléfonos de usuario, empresa y contacto CRM se identifican por tipo e ID. La verificación de teléfono comprueba la marca en la base sin enviar SMS ni acreditar la titularidad de la línea.

Las notas ordinarias se separan por empresa para un mismo contacto, también para Super Admin. Se comprueba que las peticiones rechazadas no alteran las columnas de la nota. La prueba histórica verifica visibilidad y seis operaciones denegadas (texto, recordatorio, relevancia, fijación, archivo y borrado) en dos contextos, uno con Super Admin. La migración 2026_02_27_120000_make_user_notes_company_id_nullable modifica la nulabilidad solo en MySQL. SQLite omite ese caso explícitamente, sin alterar su esquema.

## Diferencias de acceso conservadas por decisión del responsable

- El grupo de rutas exige autenticación, acceso al panel y contexto empresarial. No hay un permiso de acción específico en estas rutas. La pertenencia de un dato a un usuario o empresa y la autorización del administrador son comprobaciones distintas.
- Las direcciones y correos de usuario comprueban la coherencia del titular al actualizar. La selección de un principal comprueba el identificador de propietario. La verificación telefónica recibe únicamente el identificador del teléfono.
- Los datos de empresa se utilizan desde fichas compartidas. El listado de correos filtra por el ID solicitado. La actualización acepta company_id validado por existencia. Los teléfonos resuelven el propietario por tipo e ID. No se añadió un filtro de relación comercial ni se amplió el acceso. El ensayo no certifica que estos flujos estén aislados frente a empresas no vinculadas.
- La ruta phones.edit sigue sin método. Para CrmContact el retorno por defecto menciona contacts.edit, ausente del inventario. Se ensayó la vía existente con retorno explícito a crm-contacts.index. La vista rápida de cuenta pasa el tipo account, que no figura en el mapa de PhoneController. Estos flujos incompletos quedan pendientes de revisión.
- El listado admite notas sin empresa y el middleware de empresa activa impide su modificación. No se reclasificaron datos históricos.

## Cobertura y reproducción

[Detalle de las 246 rutas pendientes en 10.2](cobertura.tsv). La columna antes procede del [inventario anterior](../verify-company-writes/cobertura.tsv). El observador SQLite registró 955 peticiones en la suite completa, agrupadas por método y plantilla de URI como en 9.5.3. De las 246 rutas con solo respuestas 401, 28 cuentan ahora con pruebas autenticadas. Quedan 218, de las que 87 son escrituras. Las respuestas de redirección se contrastaron con el estado persistido.

Ejecutar `php vendor/bin/phpunit --do-not-cache-result --filter ContactDataTest` y luego sin filtro en una copia aislada con configuración comprobada y base desechable. Se utilizaron datos sintéticos, correo, notificaciones y colas simulados y tráfico externo bloqueado. La verificación se limita al backend HTTP. No se ejecutaron navegador, compilación ni despliegue.

## Regresión completa

- SQLite en memoria con observador de rutas, 287 casos superados y uno omitido de 288, 3.636 aserciones.
- MySQL 8.4.3 desechable sin instrumentación, 288 casos superados y 3.656 aserciones. Se verificó el cierre del puerto de pruebas.
- La prueba de notas históricas se ejecutó en MySQL y confirmó su visibilidad de solo lectura.
