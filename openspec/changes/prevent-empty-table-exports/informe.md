# 14.1.D · Exportaciones sin resultados y errores de consulta

Base 36798783 de refactor_laravel13. La prueba previa simuló un fallo de red y detectó una descarga indebida tanto en XLSX como en PDF. En esta fase cambia por decisión del responsable el comportamiento observado con cero filas en [13.6.4](../accept-forms-exports/informe.md).

## Resultado

TableExporter solicita al hook el modo de exportación. Con cero filas se muestra sin_resultados. Los fallos de red, estados distintos de 200, errores declarados y respuestas sin filas reconocibles producen un aviso del formato elegido sin detalles internos. En ambos casos se detiene la descarga. Las filas deben ser objetos con al menos una clave exportable. No se descartan filas defectuosas para generar un archivo parcial.

Se admiten colecciones directas, rows, data y claves de entidad, incluidas colecciones anidadas en data. Se prioriza rows y se rechaza una colección prioritaria inválida. Se declaran diez claves heredadas en cuentas contables, tipos contables, cuentas bancarias, cuentas de empresa, clientes, proveedores, campañas, listas, patrones de producto y contactos de usuarios. Las consultas internas conservan el uso de arrays heredados y la respuesta vacía ante un fallo. Sin cambios en servidor, contratos de permisos, alcance, paginación de origen o caché.

## Comprobaciones

Desde la raíz ejecutar `node openspec/changes/prevent-empty-table-exports/exports.cjs` con las dependencias disponibles. Se puede pasar como argumento el directorio aislado que contiene node_modules. Se empleó check141d, sin archivos de entorno ni peticiones reales.

- 224 acciones de exportación con JSX del componente y hook, estado inicial simulado, Axios y guardado interceptados. Se comprobaron los avisos ES/EN, filtros, parámetros de ruta, prioridad de rows, rechazo de errores y reintentos.
- 82 descargas correctas en memoria. Se releyeron las celdas de Excel y se verificaron firma, final, cabecera, orden y textos en PDF. En ambos formatos se excluyó la columna no exportable.
- 82 colecciones vacías y 60 errores, todos sin descarga. Se verificaron también dos consultas internas. La matriz lee la configuración de los 33 consumidores con claves de respuesta contrastadas con el código y filas sintéticas comunes. No ejecuta cada página completa.
- Las nueve interacciones simuladas de [14.1.B](../fix-stock-movement-pagination/pagination.cjs) siguen pasando. npm run build sin conexión completó cliente y SSR en la copia privada. Presentes 267 recursos y coincidentes por SHA-256 los 14 archivos de aplicación y traducción con la copia. Persisten los avisos previos de Sass, tamaño y resolución del logotipo en ejecución.

No se ejecutaron navegador real, endpoints HTTP, PHPUnit ni regresión global. No se regeneró la candidata. El cambio no certifica que un servidor que responde con una colección válida haya incluido todas las filas del filtro.
