# 12.1 · Inventario y criterios de aceptación

**Revisión 483d8f02 de laravel11_admin en refactor_laravel13.** Queda definido el alcance para evaluar 414 rutas. Se mantienen aparte 74 limitaciones sin retirar rutas, dar por funcionales los avisos ni autorizar producción. La aceptación global sigue abierta.

## Qué se comprobó

El inventario de [Laravel 11](../crm-regression-baseline/routes.tsv) tiene 486 combinaciones de método y URI. La revisión actual mantiene las 486 y añade GET/HEAD admin/contents/filtered-data y PUT admin/products/{product}. Los nombres secundarios cambiaron de companies.select a companies.select-form en el GET y de users.signature.delete a user-companies.signature.delete en la ruta de firma de empresa. No se infiere paridad de negocio de la coincidencia de URL.

Se contrastaron 1012 archivos versionados con la copia aislada. En SQLite en memoria se ejecutaron 453 pruebas con 6994 aserciones, 452 superadas y una omisión conocida en ContactDataTest por la nulabilidad del esquema. La [regresión de 11.10](../audit-phase-eleven/informe.md) aporta el resultado previo de MySQL, 453 correctas. El commit de cierre solo añadió documentación. No se repitió MySQL en 12.1.

| Evidencia | Resultado |
| --- | --- |
| [Matriz por área](matriz.md) y [dependencias](integraciones.md) | 17 áreas y 12 grupos de integración y operación |
| [Rutas actuales](rutas.tsv) | 488, inventario idéntico al de 11.10 |
| [Ámbito operativo](operativas.tsv) | 266 con algún 2xx y 148 con 3xx sin 2xx ni 501 |
| [Limitaciones](limitaciones.tsv) | 65 acciones sin clase o método público y nueve listados 501, incluidos los dos que también redirigen por módulo ausente |
| [Escenarios HTTP](escenarios.tsv) | 1838 solicitudes, 423 rutas observadas, 347 métodos de prueba y 1200 combinaciones de ruta y método de prueba |
| [Plan visual](visual.tsv) | 11 pantallas × dos idiomas × dos tamaños. Las 44 comparaciones de la revisión actual están pendientes. |

Las filas de escenarios incluyen controles de invitado y denegaciones. Se agrupan las variantes de datos de cada método PHPUnit y se conservan los recuentos. Una prueba sin evento RequestHandled, por ejemplo una prueba directa de servicio, no aparece en esa relación. El resultado 3xx requiere verificar destino, sesión, errores y persistencia. Los 500 deliberados en pruebas de fallo se revisan con sus aserciones. La selección de rutas operativas define el alcance de evaluación, no la aprobación de las 414.

## Propuesta de ejecución por etapas

1. **12.2 · Acceso y aislamiento.** Verificar navegador local, sesión, CSRF efectivo, roles, cambio de empresa y revocación. Probar pérdidas de acceso antes de escrituras y descargas.
2. **12.3 · Flujos operativos.** Ejecutar los escenarios de la matriz por área con datos equivalentes, comparar respuestas, validaciones y cambios de base de datos. Registrar acciones visibles que aún conducen a una limitación.
3. **12.4 · Integraciones y resiliencia.** Ejecutar trabajos simulados, fallos y reintentos, comprobar integridad en MySQL y ausencia de efectos externos. Mantener el veto a sincronizaciones reales durante los ensayos.
4. **12.5 · Comparación visual y rendimiento.** Repetir las muestras y ampliar los recorridos modificados. Revisar por separado las diferencias autorizadas y los defectos existentes.
5. **12.6 · Dictamen y reversión.** Consolidar versiones, pruebas, diferencias aprobadas, riesgos, dependencias, construcción y reversión por etapa. No fusionar, desplegar ni archivar con tareas pendientes.

## Criterios de comparación

Tomar las referencias de [escritorio y tiempos](../audit-crm-acceptance/informe.md), [móvil](../verify-mobile-parity/informe.md) y [SSR e historial](../prepare-crm-staging/informe.md). Iniciar contextos independientes de 1440 × 900 y 390 × 844 con iguales fuentes, reloj, datos, rol e idioma es/en. Repetir cada toma, comprobar errores de consola e hidratación y revisar cada diferencia inexplicada. El ancho previo móvil excede 390 en 16 combinaciones. Conservar evidencia de recortes y controles inaccesibles aunque coincidan entre versiones. Añadir a la muestra las fichas y avisos modificados en fase 11 y registrar la falta de referencia original cuando corresponda.

Para tiempos y consultas repetir la preparación de 9.4 con el mismo motor, datos, usuario, filtros y estado de caché. Separar calentamiento y comparar mediana de cinco solicitudes posteriores. No mezclar tiempo del kernel con navegador o SSR. Investigar aumentos repetibles de tiempo, consultas y cargas por fila. No fijar umbrales de negocio sin acuerdo.

En cada etapa distinguir aprobado, fallo reproducible, diferencia aceptada y bloqueado por requisito ausente. Ningún acceso cruzado, pérdida de datos, escritura inesperada, comunicación real o desviación sin explicar se considera aceptado. El consentimiento retirado en Brevo, los destinos libres de categorías y los permisos heredados siguen registrados en 11.10.

## Reproducción del inventario

Usar una copia desechable del commit sin archivos de entorno ni configuración cacheada. Verificar PHP 8.4, testing, SQLite en memoria, URL de bucle local, caché y sesión en memoria, correo simulado, red externa bloqueada y almacenamiento aislado. No arrancar el planificador. Ejecutar php vendor/bin/phpunit --do-not-cache-result con un bootstrap de prueba en la copia. En Tests\TestCase::setUp, después de parent::setUp(), registrar el siguiente observador solo durante el ensayo. Crear la salida vacía antes de cada ejecución.

```php
$this->app['events']->listen(\Illuminate\Foundation\Http\Events\RequestHandled::class, function ($event) {
    $route = $event->request->route();
    if ($route instanceof \Illuminate\Routing\Route) {
        file_put_contents(base_path('requests1201.tsv'), implode("\t", [
            implode('|', $route->methods()), $route->uri(), $event->response->getStatusCode(),
            static::class, $this->name(),
        ])."\n", FILE_APPEND);
    }
});
```

Cruzar por métodos declarados y plantilla URI con el inventario de 11.10, contrastar los códigos con respuestas.tsv de esa auditoría y agrupar por clase y método. No registrar URL real, parámetros, cuerpo, cabeceras ni identidad del usuario. Mantener el desglose de limitaciones acordado. Esta fase no altera código de aplicación, pruebas versionadas ni dependencias.
