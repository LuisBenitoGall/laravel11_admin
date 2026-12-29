# 12.3 · Contraste de flujos operativos

Revisión a7634c09 de refactor_laravel13. Se contrastaron 939 archivos de aplicación, configuración, pruebas y recursos con la copia aislada. El inventario de 488 rutas coincide con 12.1. La evidencia cubre las [17 áreas](../define-crm-acceptance/matriz.md) con el alcance indicado en [áreas](areas.tsv) y [contraste por prueba](contraste.tsv).

## Resultados

- PHP 8.4.27, PHPUnit 12.5.37. MySQL desechable cerrado al terminar, 454 pruebas y 7026 aserciones. SQLite en memoria, 453 aprobadas y 7006 aserciones. El primer intento MySQL quedó descartado por un error de paso por referencia en el observador temporal. Se corrigió y repitió desde cero.
- SQLite registró 1842 solicitudes. Se conservaron las 1838 combinaciones con repetición de método, URI, estado y prueba de 12.1. Se añadieron los cuatro POST del selector de 12.2 (dos 419, un 403 y un 302).
- MySQL registró 1856 solicitudes. Las 14 adicionales corresponden a siete rutas del caso de notas sin empresa, omitido en SQLite por nulabilidad. Dos lecturas 200 y doce denegaciones 403 sin operaciones de escritura observadas.
- En los 1201 pares de ruta y prueba comunes coinciden los estados con repeticiones, el número de excepciones de validación detectadas y los recuentos de cada operación de escritura. Los 500 observados corresponden a ensayos de fallos previstos. Las pruebas de retirada de usuarios, altas de empresa, formularios externos y publicación de contenidos comprueban también la reversión de cambios.
- Se observaron las 414 rutas del ámbito operativo y los nueve índices con 501. Una redirección por sí sola no acredita éxito. Se mantienen aparte las [74 limitaciones](../define-crm-acceptance/limitaciones.tsv). El área 17 no aporta rutas ejecutables.

## Acciones de interfaz

- AccountingAccountType/Index.jsx ofrece eliminar con accounting-account-types.destroy (líneas 168–182). El controlador carece del método. La edición también referencia la ruta.
- Customer/Index.jsx y Provider/Index.jsx tienen comentadas las dos importaciones. Las referencias heredadas a customers.update y providers.update en Edit.jsx no corresponden al guardado real de la ficha compartida mediante companies.update.
- Partials/Sidebar.jsx genera enlaces según el slug de cada funcionalidad. Los nueve índices del área 15 pueden conducir al aviso 501 si se ofrecen en el menú. Su visibilidad depende de la configuración. No se presupone que los 65 destinos restantes aparezcan en pantalla. El selector inicial companies.select-form sigue pendiente.

## Reproducción y lectura

En cada copia aislada seguir las [precauciones de 12.1](../define-crm-acceptance/informe.md), verificar la conexión efectiva desechable, cachés y bloqueo de servicios externos. Copiar observador.php.txt como observer1203b.php en la raíz de la copia sin sustituir tests/TestCase.php. Partir de requests1203.tsv vacío en cada ejecución de php vendor/bin/phpunit --do-not-cache-result --bootstrap observer1203b.php. Guardar cada salida TSV por separado. Ejecutar node contraste.cjs archivoSQLite archivoMySQL desde este directorio. Revisar las diferencias impresas y los dos TSV generados.

La base contiene cantidad y estados únicos. Cada columna de motor contiene estados ordenados con repetición, excepciones ValidationException asociadas a la respuesta, INSERT, UPDATE, DELETE y REPLACE separados por punto y coma. El guion indica ausencia. Se cuentan sentencias desde RouteMatched hasta RequestHandled, incluidas las revertidas. Se excluyen valores, consultas y cuerpos. Las validaciones personalizadas pueden no producir esa excepción. Los recuentos complementan las aserciones sobre datos. No demuestran igualdad de cada fila ni paridad exhaustiva con Laravel 11.

## Navegación local

Chromium con sesión privada, SQLite desechable y tráfico externo bloqueado. Tras entrar por el formulario, el usuario con marketing pero sin marketing-campaigns.index fue redirigido desde el listado a forbidden incluso con el módulo contratado. El 200 final correspondía al aviso. MarketingCampaignFilterRequest exige el segundo permiso. Al añadirlo al usuario sintético se obtuvo el componente de campañas esperado, recarga 200, vuelta al panel y avance al listado. Se repitieron cambio A/B, denegación de edición y revocación. Tras un timeout en la carga inicial, la repetición con mayor margen completó 28 controles sin errores JavaScript. Se bloquearon 24 solicitudes externas y se cerró el servidor.

La sesión de Marketing sin módulo CRM recibió 404 en el widget crm-contacts.new, bajo module_setted:crm, y 403 en recordatorios de empresa. No se consideran lecturas positivas. La suite sí registra 200 para crm-contacts.new en otro contexto. Se probó acceso por URL, sin recorrer cada menú ni cada formulario en el navegador. Quedan fuera de este resultado la hidratación SSR, las 44 comparaciones visuales, la plantilla XLS original ausente y la resiliencia de integraciones de 12.4. Se mantienen los riesgos de la matriz, incluido el consentimiento posterior al alta en Brevo. Sin autorización para producción.
