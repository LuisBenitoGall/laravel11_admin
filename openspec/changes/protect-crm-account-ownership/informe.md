# Fase 11.2 — Titularidad de cuentas CRM

Base 61072a50 en refactor_laravel13. Sin cambios de rutas, datos históricos ni dependencias.

## Escenarios y pruebas

- CrmAccountOperationsTest, test_account_actions_follow_persisted_ownership. Cinco casos cubren al titular, a otro titular y la ausencia de titular, permisos generales y propios, suplantación en el cuerpo, controles Inertia y vínculos de contactos. El creador no obtiene acceso por serlo. El rechazo de PUT por titularidad devuelve 403.
- test_own_does_not_allow_edit_side_effects_contacts_or_status y test_edit_alone_does_not_authorize_mutations_and_super_admin_stays_local comprueban separación de permisos y contexto. La apertura autorizada aún crea o restaura la empresa. Un usuario con update.own sin edit puede guardar por PUT pero no abrir la ficha a la que redirige.
- Se mantienen las pruebas de conversión de CrmAccountOperationsTest. La interfaz filtra por customers.create y providers.create. El servidor conserva la comprobación de cuenta local, identificadores coincidentes y destino válido sin exigir esos permisos.
- CommercialRelationsTest conserva la sincronización de datos generales mediante companies.update y rechaza cuentas externas. Se mantiene la excepción detallada en design.md.

## Evidencia

Copia aislada de laravel11_admin con PHP 8.4, datos sintéticos, red externa bloqueada y configuración comprobada. Repetir únicamente con aislamiento equivalente.

- vendor/bin/phpunit --do-not-cache-result --filter "CrmAccountOperationsTest|CommercialRelationsTest" en SQLite en memoria. 42 pruebas y 499 aserciones correctas.
- vendor/bin/phpunit --do-not-cache-result en MySQL 8.4 desechable. 435 pruebas correctas y 6336 aserciones. Cierre verificado.
- Misma suite en SQLite en memoria con observador de rutas. 434 correctas y 6316 aserciones. Una omisión conocida en ContactDataTest por la nulabilidad de company_id exclusiva de MySQL. Inventario idéntico a 11.1 con 488 rutas.
- Vite build y build --ssr en destinos independientes, 3127 y 273 módulos. Prueba JSX aislada con hooks simulados para el botón y envío de direcciones y la baja de una fila autorizada entre dos cuentas. Sin prueba visual de navegador ni de concurrencia.
- Coincidencia de los diez archivos de código y pruebas con la copia ensayada. Sintaxis PHP correcta, git diff --check sin errores y openspec validate --all --strict con 70 elementos válidos.
