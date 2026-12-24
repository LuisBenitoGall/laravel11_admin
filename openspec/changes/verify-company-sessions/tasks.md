## 1. Sesión y separación entre empresas
- [x] 1.1 Caracterizar los cambios de empresa y solicitudes denegadas.
- [x] 1.2 Probar revocación de vínculos y filtrado de exportaciones.
- [x] 1.3 Validar la suite completa en ambos motores y documentar límites.

## Evidencia del bloque 9.3.2

En la referencia 2ce8f69f fallaron seis de ocho pruebas iniciales. Se admitía una empresa de destino inactiva, una vinculación revocada no interrumpía la exportación, el refresco conservaba una empresa desactivada o una configuración obsoleta y la caché reutilizaba resultados entre usuarios o tras revocar una segunda vinculación.

La versión final de tests/Feature/CompanySessionTest.php pasó de forma aislada en SQLite con diez casos y 105 aserciones. Comprueba los dos selectores, el reemplazo de módulos y configuración, la permanencia en la empresa válida ante solicitudes denegadas, la retirada del vínculo secundario en Inertia y la recepción del aviso por Auth/Login. El aviso se comprobó en las propiedades de la respuesta, sin una nueva comparación visual.

En la primera ejecución completa MySQL detectó un caso de Brevo que creaba la empresa activa con estado aleatorio. Se fijó esa precondición en BrevoMarketingListExportTest y se añadió una comprobación de cola vacía al rechazar una lista ajena. Se mantuvo la aserción 403. No se conectó con Brevo.

Para repetir la prueba usar vendor/bin/phpunit tests/Feature/CompanySessionTest.php en una copia aislada con base desechable y servicios simulados. Ejecutar después vendor/bin/phpunit en ambos motores.

Resultado final en SQLite en memoria y MySQL aislado por separado. 164 pruebas y 939 aserciones por motor sin errores, fallos ni omisiones. Se detuvo el servidor MySQL de pruebas.
