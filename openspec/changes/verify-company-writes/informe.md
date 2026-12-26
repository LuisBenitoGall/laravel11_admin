# 10.2 · Cobertura autenticada de escrituras

Base d6878985 de refactor_laravel13. Se han añadido pruebas para 20 escrituras y cinco consultas antes observadas únicamente con respuesta 401. El [arreglo de cuentas bancarias](../fix-bank-account-update/informe.md) se revisa por separado.

## Selección y resultados por flujo

| Ámbito | Escrituras | Consultas | Evidencia comprobada |
|---|---:|---:|---|
| Áreas de negocio | 4 | 1 | Alta, edición, validación, guardado, estado y baja lógica |
| Centros de trabajo | 5 | 1 | Ciclo anterior y borrado del logotipo en disco simulado |
| Cuentas bancarias | 4 | 1 | Alta, pantalla de edición, validación, guardado, estado y baja lógica |
| Notas de empresa | 7 | 2 | Alta, edición, relevancia, recordatorio, fijación, archivo, baja, listado y próximos recordatorios |

CompanyWriteTest usa dos empresas vinculadas a la misma persona. Verifica los datos tras operaciones autorizadas con permisos ordinarios. Comprueba también denegaciones locales sin permiso y con Super Admin sobre registros de la empresa no seleccionada. Verifica que el logotipo no se elimina al rechazar el acceso. La prueba de notas distingue la empresa propietaria de la empresa sobre la que se escribe. Guardar una nota sin permiso redirige a la página de error 403 mediante CustomAuthorizationException. El estado HTTP de esa redirección es 302. También se comprueba que no se creó la nota.

## Cobertura HTTP

[Inventario actualizado](cobertura.tsv) de las rutas con solo 401 en la [medición de 9.5.3](../review-route-coverage/informe.md). Agrupación por métodos registrados y URI del evento RequestHandled. Se observaron 875 peticiones en SQLite. El número de rutas ejercitadas continúa en 421 de 487. La mejora está en qué se comprueba dentro de cada ruta.

| Mejor respuesta por ruta | 9.5.3 | Tras 10.2 |
|---|---:|---:|
| Algún 2xx | 81 | 98 |
| Redirección sin 2xx | 59 | 72 |
| Solo 401 | 276 | 246 |
| Otros errores sin éxito ni redirección | 5 | 5 |
| Sin petición | 66 | 66 |

De las 30 rutas que dejaron de tener solo 401, cinco corresponden a la fase 10.1 (cuatro de centros de coste y users.update) y 25 a las pruebas nuevas. Permanecen 110 rutas de escritura con solo 401 frente a las 132 de 9.5.3. Priorizar en el siguiente lote datos de contacto, notas de usuario y relaciones de empresa. Las acciones incompletas siguen pendientes de revisión. Una redirección por sí sola no indica una escritura correcta.

## Reproducción

En una copia de pruebas sin configuración real y con conexión verificada a SQLite en memoria o MySQL desechable, ejecutar `php vendor/bin/phpunit --do-not-cache-result --filter "CompanyWriteTest|BankAccountUpdateTest"`. Para la suite completa retirar el filtro. Se simuló almacenamiento público, correo y colas en los casos de empresa y se bloquearon conexiones externas. Para la estadística se siguió el observador de 9.5.3 solo en SQLite. Las pruebas nuevas de ambos cambios suman nueve casos y 209 aserciones en SQLite.

No se ejecutaron navegador, compilación ni despliegue. Los formularios se verificaron por HTTP y propiedades Inertia. No se modificaron permisos ni esquema.

La regresión completa conjunta pasó en SQLite en memoria y MySQL desechable con 279 pruebas y 3.449 aserciones por motor. Se verificó el cierre del puerto de pruebas.
