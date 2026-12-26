# Fase 10.4 · Cuentas CRM y conversión comercial

Cambio vinculado a refactor-laravel13-php84 sobre b38f12a9. Sin migraciones, cambios de interfaz ni alteraciones del inventario de rutas.

## Evidencia por escenario

En una copia aislada con PHP 8.4, datos sintéticos, comunicaciones externas bloqueadas y base desechable, ejecutar vendor/bin/phpunit --filter CrmAccountOperationsTest y después vendor/bin/phpunit sin filtro. En SQLite usar :memory: y en MySQL una instancia exclusiva de pruebas.

Antes del ajuste fallaron dos de los diez casos. La edición mostraba dos contactos en vez de uno y una conversión discordante redirigía con 302 en lugar de devolver 422 en JSON. Tras el ajuste pasaron los diez casos, con 162 aserciones.

- Gestión autorizada y denegaciones. Se comprueban reutilización por NIF, listado, exportación, vista rápida, actualización, estado, baja y desvinculación local, incluidos rechazos por permiso y empresa con Super Admin.
- Datos vinculados. Edición y exportación filtran por empresa y cuenta. La clave de caché incluye también ruta, usuario y filtros. Se excluyen contactos históricos incoherentes sin reescribirlos.
- Maestro ausente. El GET de edición conserva la creación o restauración de la empresa vinculada. Abrir la ficha puede escribir datos.
- Conversión. Se prueban cliente, proveedor y ambos, repetición sin duplicar, opción omitida, falta de selección, identificador ausente o distinto y cuenta ajena. La validación rechaza discrepancias antes de escribir. Una cuenta ajena con identificadores coincidentes devuelve 404.

## Decisiones y límites

La interfaz condiciona las opciones a customers.create y providers.create. El servidor conserva la conversión sin exigir esos permisos específicos. La ruta admite crm-accounts.update.own pero la validación exige el permiso general. El borrado admite destroy.own sin comprobar titularidad. Estas diferencias siguen pendientes de revisión funcional. La búsqueda sin método continúa sin habilitar. Sin prueba visual de navegador.

## Regresión

- SQLite en memoria con observador de rutas, 297 de 298 pruebas superadas y 3.798 aserciones. Se omite la prueba de notas históricas por la restricción de nulabilidad de SQLite.
- MySQL 8.4.3 desechable, 298 de 298 superadas y 3.818 aserciones, incluidas las notas históricas. Cierre del puerto comprobado.
- cobertura.tsv compara las 218 rutas con solo 401 de la fase 10.3 con los estados registrados en 994 peticiones de la suite. Once rutas de cuentas alcanzan respuestas 200 o 302. Quedan 207 con solo 401, incluidas 82 escrituras. Los códigos HTTP miden rutas ejercitadas y las aserciones verifican los efectos.
