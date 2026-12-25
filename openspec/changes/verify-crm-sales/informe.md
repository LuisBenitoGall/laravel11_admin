# Fase 9.3.9 · Contactos, leads y oportunidades

Base db23bcb9 de refactor_laravel13. Laravel 13.49 y PHP 8.4.27. Datos sintéticos en copia aislada. Los archivos probados coinciden por hash con la rama.

## Comportamiento verificado

- CrmSalesTest añade seis pruebas y 155 aserciones. Antes de las correcciones se reprodujeron cinco fallos. La sexta prueba verifica la diferencia de acceso conservada a petición del responsable.
- Contactos y leads mantienen la empresa activa frente a parámetros de consulta. Los leads se limitan a clp. Se comprueba una misma empresa vinculada a cuentas de dos empresas del CRM. En la primera ejecución MySQL la empresa vinculada se generó inactiva de forma aleatoria. La prueba final fija el estado activo y verifica después que al desactivarla desaparece la cuenta de la exportación. El recurso selecciona el identificador, nombre y enlace de la cuenta del contexto activo.
- Al crear una lista se conserva la pantalla de origen, los filtros simples y anidados, y los parámetros de selección. Un cambio de empresa desactiva la selección de una lista ajena. Si la petición anterior no indica el origen se vuelve a contactos.
- Se comprueban creación, lectura, edición, cambio de empresa y eliminación lógica de oportunidades. El contacto procede del maestro global y no cambia al editar. Se rechazan usuarios inexistentes y cuentas ajenas o eliminadas. Si falta el estado se usa el valor inicial 1 al crear y se conserva el anterior al editar.
- La vista rápida requiere crm-opportunities.index dentro del módulo CRM y solo ofrece el enlace de edición con crm-opportunities.edit. No devuelve el correo del contacto ni la cuenta de otra empresa. Se conservan las columnas actuales. Las consultas filtradas de oportunidades evitan ambigüedades SQL. La exportación mantiene la clave users y deja de reutilizar resultados obsoletos tras editar o eliminar.

## Evidencia

- SQLite en memoria y MySQL aislado completaron cada uno 255 pruebas y 1.883 aserciones sin errores. Se cerró el servidor de pruebas.
- Con y sin caché se comprobaron 487 rutas sin diferencias inesperadas de método, URL o nombre. Las pruebas de contratos y ventas pasaron en ambos modos con siete pruebas y 171 aserciones. Cambió el permiso de la ruta de detalle, no su dirección.
- Chrome local verificó la [vista rápida](oportunidad.png), el enlace a edición, la respuesta 303 al guardar y la persistencia tras recargar con respuesta 200. Al crear una [lista desde leads](leads.png) se conservaron el origen y el filtro de nombre. Se repitió la navegación tras tiempos de espera iniciales. La ejecución final terminó sin errores de JavaScript.
- Cliente y SSR compilaron en el proyecto y en la copia aislada. Renderizado SSR de prueba con HTTP 200. Persisten siete avisos del cliente sobre recursos sin resolver.
- Para reproducir en una copia de pruebas aislada, ejecutar vendor/bin/phpunit --filter CrmSalesTest y la suite completa en cada motor, con correo y colas de prueba y acceso externo bloqueado.

## Decisiones y límites

La pantalla de leads exige leads. Su exportación sigue disponible para usuarios autorizados a entrar en el panel sin el permiso específico, según la decisión del responsable. No se modificaron los permisos de alta de listas ni el maestro de usuarios. Las columnas tipo, inicio y fin siguen sin datos propios en el esquema de oportunidades. El filtro de fechas utiliza la fecha de creación. No se ha comprobado el contenido de un fichero descargado en Chrome. La exportación se verificó en el contrato de datos HTTP.

Sin migraciones, cambios de dependencias, comunicaciones externas ni despliegues.
