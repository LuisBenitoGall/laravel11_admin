# 14.1.H · Consola del cliente

Base 62e090e7 en refactor_laravel13. [Inventario de llamadas activas](inventario.tsv) con ubicación anterior y final. La comparación cubre 274 fuentes JS, JSX y TS de resources/js, sin el paquete heredado app.js ni la instantánea ziggy.js, como en la auditoría inicial.

| Nivel | Auditoría 14.1 | Inicio 14.1.H | Final |
|---|---:|---:|---:|
| log | 45 | 44 | 0 |
| error | 64 | 62 | 62 |
| warn | 6 | 6 | 6 |

Las fases 14.1.C y D ya habían retirado un mensaje de éxito de bancos y dos errores de TableExporter. En esta fase se retiraron 38 callbacks de éxito o finalización dedicados exclusivamente a imprimir, más seis trazas sobre selección y escritura. Se retiró el manejador sin uso de CompanyFormSearch cuyo único efecto era imprimir la opción y dos comentarios de depuración de UserPassword.

Las 68 llamadas de diagnóstico conservan su nivel y operación. Se retiraron los datos variables, incluido el HTML, los parámetros de rutas, las imágenes y los objetos de error. StatusButton conserva el código HTTP de fetch. Los fallos de guardado indican el formulario. La consola ya no incluye el detalle variable de la causa en esos puntos. No se modificaron mensajes visibles, permisos ni endpoints.

## Evidencias y reproducción

Desde la raíz, con las dependencias instaladas, ejecutar los siguientes controles. Se admite un argumento adicional con el directorio de dependencias de la copia privada.

~~~powershell
node openspec/changes/clean-client-console/check.cjs
node openspec/changes/clean-client-console/interactions.cjs
node openspec/changes/prevent-empty-table-exports/exports.cjs
node openspec/changes/protect-bank-identifiers/forms.cjs
node openspec/changes/fix-stock-movement-pagination/pagination.cjs
~~~

- El control Babel de esta revisión comparó los 48 archivos cambiados con 62e090e7 tras descontar las trazas, sus argumentos, los callbacks exclusivos de registro y el manejador sin uso. Verificó también nivel, cantidad y argumentos de los diagnósticos. El inventario se comprobó en una segunda ejecución.
- Con JSX real y adaptadores simulados se verificaron validación, error, éxito y cierre del modal de funcionalidades, envío PUT de roles, HTML inesperado, fallo y recuperación con respuesta válida de la vista rápida. Las tres llamadas de error capturadas no contenían el marcador sintético.
- Pasaron 224 escenarios de exportación, alta y edición de bancos y nueve interacciones del paginador de movimientos.
- npm run build sin conexión en check141h completó cliente y SSR. Se localizaron los 267 recursos y se contrastaron por SHA-256 los 48 archivos con la copia compilada. Persisten los avisos previos de Sass, tamaño y resolución del logotipo en ejecución.

No se ejecutaron navegador real, PHPUnit, regresión integral ni regeneración de la entrega. El inventario cubre llamadas directas a console en las fuentes seleccionadas. No evalúa mensajes de dependencias, del navegador o de código generado.
