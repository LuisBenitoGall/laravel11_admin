# 14.1.K.1 — Baja de funcionalidades

Cambio independiente posterior a [la estabilización de lecturas](../stop-functionality-refresh-loop/informe.md). La acción anterior era un enlace GET bajo modules.edit. El servidor ya exigía DELETE y functionalities.destroy. La edición de módulo incorpora el permiso resuelto por el servidor. El botón conserva el icono y las clases, usa la confirmación existente de useTableManagement y llama a refreshData únicamente al completarse la baja. No se modifican el controlador de baja, las rutas, los permisos otorgados, los catálogos ni los esquemas.

## Resultados

- En Chrome, PHP-CGI y SQLite sintético se abrió la pestaña, se efectuaron dos exportaciones vacías y se creó una funcionalidad. Cuatro consultas al listado. Se canceló la confirmación sin escritura ni recarga. Al aceptar se envió un único DELETE al ID de la fila. La respuesta 303 volvió a la pestaña, desapareció la fila y se contó una quinta consulta. No se registraron excepciones de página.
- En una segunda pestaña se simuló exclusivamente el permiso falso en las propiedades de Inertia. La fila y la edición seguían visibles y la acción de baja no aparecía.
- AccessAdministrationTest verificó desde Laravel el permiso falso, DELETE 403 y registro intacto para un usuario con modules.edit y functionalities.index. Tras conceder functionalities.destroy, la misma edición devolvió el permiso verdadero y DELETE produjo redirección y baja lógica.
- Suite PHPUnit completa en la copia privada con PHP 8.4.27, servicios externos bloqueados, datos sintéticos y observador de 12.3. SQLite en memoria pasó 510 de 511 casos, 9215 aserciones y una omisión por la nota histórica sin empresa. MySQL 8.4 desechable pasó 511 casos con 9240 aserciones. Se comprobó el directorio de datos y el cierre del proceso.
- Registros HTTP de SQLite y MySQL de 2061 y 2077 peticiones respectivamente. Descontadas las cuatro del caso nuevo, los registros ordenados de ruta, método, estado, prueba, validación y operaciones de escritura coinciden con 14.1.K. La comparación no incluye cuerpos ni tiempos.
- Vite cliente y SSR completados con los cambios juntos, 273 archivos del manifiesto presentes. Persisten los avisos previos de Sass, resolución de logo y tamaño de paquetes.

## Cómo repetir

Desde la copia privada de pruebas descrita en el [primer cambio](../stop-functionality-refresh-loop/informe.md), con $lectura y $baja apuntando a las rutas absolutas de ambos expedientes, ejecutar lo siguiente.

~~~powershell
node "$lectura/preparar.cjs" "$baja/baja.cjs"
./runK1.ps1
~~~

Para el contraste de servidor aplicar el [aislamiento de 14.1.K](../regress-branch-8e553500/reproduccion.md). El recorrido de navegador se limita a Funcionalidades. No se repitieron las 92 vistas ni la matriz completa de los 33 consumidores. No se desplegó la aplicación.
