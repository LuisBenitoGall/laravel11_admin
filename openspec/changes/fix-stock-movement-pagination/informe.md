# 14.1.B · Paginación de movimientos

Base f6e30225 en refactor_laravel13. El primer clic de avance en [la prueba JSX](pagination.cjs) reprodujo stock_movements.index frente a stock-movements.index de routes/web.php. Al corregir únicamente el nombre se reprodujo el segundo fallo. Sin orden en la consulta, el hook añadía name asc aunque StockMovementController aplica name DESC.

Index.jsx reenvía queryParams y solo establece page y per_page, manteniendo preserveState. No cambia la ordenación del servidor, el catálogo global, las rutas, el módulo stocks ni el permiso stock-movements.index.

## Evidencias

- Desde la raíz, ejecutar `node openspec/changes/fix-stock-movement-pagination/pagination.cjs` con las dependencias instaladas o añadir como argumento la ruta de la copia que las contiene. Nueve clics correctos en el JSX del listado y Pagination con el hook real, estado inicial simulado y router simulado. Incluye enlaces deshabilitados, avance y retorno, tamaños 10 y 25, filtros, orden implícito y ambos sentidos explícitos. Verifica la petición y preserveState, sin navegador.
- [StockMovementTest](../../../tests/Feature/StockMovementTest.php) pasó completo en la copia privada check141b con PHP 8.4.27 y SQLite en memoria. Nueve pruebas y 585 aserciones, incluido acceso por permiso y módulo. El nuevo caso contrasta todas las filas de las páginas 1, 2 y 1 con once coincidencias y un registro excluido en dos órdenes. Se simuló correo, notificaciones, almacenamiento y cola, con conexiones externas bloqueadas. Tras fallar el reconocimiento de permisos del sandbox se ejecutó PHPUnit fuera de este con phpunit.xml y el mismo aislamiento de datos. No ejecutar contra servicios compartidos.
- npm run build sin conexión en esa copia completó cliente y SSR y se localizaron los 267 recursos. Persisten los avisos previos de Sass, tamaño y resolución del logotipo en ejecución. Se verificaron por SHA-256 los dos archivos modificados frente a la copia. Sin regresión global, MySQL, despliegue ni regeneración de la entrega.
