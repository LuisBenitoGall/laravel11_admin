# Fase 9.3.4 · Productos y catálogo

Verificación local sobre Laravel 13.49 y PHP 8.4, con datos sintéticos. Sin migraciones de aplicación ni operaciones en producción.

| Comprobación | Resultado |
| --- | --- |
| SQLite en memoria | 207 pruebas, 1.249 aserciones, sin fallos |
| MySQL aislado | 207 pruebas, 1.249 aserciones, sin fallos |
| Rutas con y sin caché | 487 en ambos casos, sin diferencias inesperadas. Se añadió PUT products.update |
| Cliente y SSR | Compilación correcta. Persisten avisos de obsolescencia y siete referencias CSS sin resolver durante la compilación |
| SSR de acceso | Respuesta HTTP 200 |
| Chrome local | Tras reintentar el primer acceso por tiempo de espera, el guardado devolvió 303 y la recarga 200, sin errores JavaScript |

Las 17 pruebas nuevas cubren productos, patrones, exportaciones, configuración y categorías. Se amplió también la prueba de contratos de rutas. Se comprobó por hash la coincidencia del código modificado y las pruebas con la copia aislada.

En Chrome la referencia cambió de ANTES a R-934. Se conservaron el nombre «Prueba catálogo» y el estado inactivo tras recargar. [Ver captura de edición](edicion.png).

## Límites pendientes

- La configuración persiste company_settings.public_catalogue. ProductPolicy consulta indicadores distintos en Company y su comprobación de módulos difiere de la usada por las rutas internas. Se mantiene la política existente. La prueba de lectura externa simula un indicador público y no acredita que el ajuste publique productos. No hay ruta pública de productos.
- Centro de coste y patrón siguen visibles y deshabilitados en la edición hasta definir su persistencia.
- Las categorías se prueban en los entornos existentes. No se añadió un entorno específico de productos. La operación masiva que devuelve 204 sigue sin implementar.

