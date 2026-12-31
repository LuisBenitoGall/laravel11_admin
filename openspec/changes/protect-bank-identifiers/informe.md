# 14.1.C · SWIFT y LEI de bancos

Base 02619dd8 de refactor_laravel13. El alta y la edición manuales comparten reglas en ValidatesBankIdentifiers. Se eliminan espacios y guiones ASCII antes de validar caracteres y longitudes, se convierten las letras a mayúsculas y se completa SWIFT de ocho con XXX. Se admiten SWIFT de once y LEI de veinte. Los códigos de otros bancos siguen reservados tras una baja lógica. La edición utiliza solo los identificadores presentes y validados. Vacío o null borra el campo y omitirlo lo conserva.

Se quitaron los límites brutos que podían truncar el pegado en ambos formularios. En edición se muestran los errores de los dos campos recibidos por router.post y se limpian tras el éxito. Se añadió el mensaje de longitud SWIFT en español e inglés. El modelo, los catálogos JSON, las importaciones, el esquema, las rutas y los permisos permanecen intactos.

## Comprobaciones

- Referencia de [FinancialCatalogTest](../../../tests/Feature/FinancialCatalogTest.php) con 16 pruebas y 869 aserciones. Los tres nuevos casos fallaron antes del ajuste del servidor. Se obtuvo null al guardar un SWIFT con separadores y dos redirecciones en lugar de errores de validación.
- En la copia privada check141c con PHP 8.4.27, PHPUnit 12.5.37, SQLite en memoria, servicios simulados y conexiones externas bloqueadas, ejecutar únicamente en esas condiciones `php vendor/bin/phpunit --do-not-cache-result tests/Feature/FinancialCatalogTest.php`. Pasaron 19 pruebas y 969 aserciones. Incluyen alta, actualización, omisión, borrado, entradas inválidas, reserva tras baja, valor propio, permisos e importación. PHP se ejecutó fuera del sandbox por las restricciones de lectura detectadas en 14.1.B.
- Desde la raíz, `node openspec/changes/protect-bank-identifiers/forms.cjs` admite como argumento opcional la copia con node_modules. Pasaron Create y Edit con JSX real y adaptadores simulados. Comprueba valores sin truncar, envío, mensajes y limpieza en edición.
- npm run build sin conexión completó cliente y SSR en la copia. Se localizaron los 267 recursos. Persisten los avisos previos de Sass, tamaño de paquetes y resolución del logotipo en ejecución. Se contrastaron los nueve archivos de aplicación, traducción y prueba con la copia mediante SHA-256.

No se ejecutaron navegador real, MySQL ni regresión global. No se modificaron datos históricos ni se regeneró la entrega. Los índices únicos siguen siendo la última protección ante escrituras simultáneas. No se probó concurrencia.
