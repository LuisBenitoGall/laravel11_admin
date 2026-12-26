# 9.5.3 · Contratos y cobertura de rutas

Rama refactor_laravel13, base cae039f3 tras db1eea3c. No se modificaron controladores, rutas, permisos ni interfaz. El inventario por reflexión de Laravel 13.49 en la copia coincide con el de 9.4 en métodos, URI, nombre, acción, middleware y resolución.

## Revisión de las 66 acciones

[Detalle por ruta](acciones.tsv). Son 61 GET con HEAD, dos PUT y tres DELETE. Falta MarketingController y en los otros 65 casos falta un método público. La búsqueda de nombres literales en app, resources/js, resources/views y database/seeders excluye el catálogo generado ziggy.js. Se revisó el contexto de los resultados. No se deduce el uso real de menús dinámicos, URL escritas directamente o clientes externos.

| Clasificación | Rutas | Evaluación |
|---|---:|---|
| Referencia directa | 3 | Revisar los caminos descritos abajo |
| Función local sin enlace al formulario | 2 | customers.update y providers.update aparecen en handleSubmit sin invocación en esas vistas. El formulario compartido usa companies.update |
| Código comentado | 2 | customers.import y providers.import |
| Solo permisos | 4 | attributes.index, customers.show, payment-methods.index y permissions.edit |
| Homónimo | 1 | search aparece como campo o tipo de entrada |
| Sin literal | 54 | Comprobar especialmente accounting-accounts-usages.destroy y user-companies.signature.delete antes de tomar decisiones sobre escrituras |

1. accounting-account-types.destroy está configurada como acción de eliminación en el listado y en opciones de edición. Revisar la regla de borrado y sus relaciones antes de habilitarla.
2. CompanyController::refreshSession contempla redirigir a companies.select-form sin empresa seleccionada y con varias disponibles. Revisar la alcanzabilidad y conservar la regla de cierre de sesión si se pierde la vinculación. No seleccionar empresa automáticamente.
3. marketing-campaigns.show aparece en la vista rápida de campañas. Sigue pendiente por decisión expresa de 9.3.6.

La lista de excepciones de tests/Fixtures/unresolvedRoutes.php fija nombres y destinos. Si se recupera una acción, revisar su prueba funcional y retirar del inventario únicamente la excepción correspondiente. La comprobación no carga esas acciones por HTTP.

## Regresión y medición

PHP 8.4.27, PHPUnit 12.5.37, 264 pruebas y 3.065 aserciones correctas por motor. SQLite en memoria con observador de peticiones y MySQL 8.4.3 desechable sin instrumentación. El primer arranque MySQL se descartó al fallar la conexión de verificación. Se cerró su proceso hijo y se verificó el puerto antes de crear la segunda instancia. En esta se validaron el directorio, servidor local, conexión de pruebas y base dedicada antes de PHPUnit. Puerto cerrado al terminar.

[Resultados por método y URI](cobertura.tsv). La columna antes corresponde a 9.4 y ahora a esta fase. Se cuentan eventos RequestHandled con ruta identificada, sin contar HEAD por separado. De 134 rutas con petición se pasa a 421 de 487 (86,4 %), con 752 peticiones. Las 66 sin petición coinciden con las acciones incompletas.

| Mejor respuesta observada | Antes | Ahora |
|---|---:|---:|
| Algún 2xx | 73 | 81 |
| Algún 3xx sin 2xx | 56 | 59 |
| Solo 401 | 0 | 276 |
| Otros casos sin éxito ni redirección | 5 | 5 |

No equivale a cobertura funcional completa. Las redirecciones pueden corresponder a escrituras o a bloqueos. Siguen sin caso positivo observado categories.edit, categories.move, product-patterns.status, products.edit y verification.verify. Priorizar pruebas autenticadas en escrituras y operaciones entre empresas.

## Escenarios y reproducción

En copia desechable con APP_ENV testing, sin .env ni caché de configuración, clave efímera, correo y caché en memoria, salida externa bloqueada y conexión verificada, ejecutar `php vendor/bin/phpunit --do-not-cache-result --filter CoverageTest` para los casos nuevos o quitar el filtro para la suite completa.

- AdminRouteCoverageTest compara el inventario revisado y envía peticiones JSON sin sesión a las 277 rutas administrativas de guestRoutes.php. Exige middleware auth, coincidencia de nombre tras resolver la URL y 401. Cuatro de ellas también se ejercitan con sesión.
- CostCenterCoverageTest prueba alta vinculada a la empresa activa, vista Inertia, edición persistida, validación, permiso y cambio de estado dentro y fuera de la empresa para Super Admin. No verifica el callback React ni acredita el aislamiento de todas las operaciones. Revisar en particular edit, update y destroy, que reciben un modelo por enlace de ruta sin filtro de empresa visible en esos métodos.
- AuxiliaryRouteCoverageTest cubre las otras diez rutas con destino disponible. Incluye selección geográfica ordenada, cookies, idioma, salud, sesión de verificación pendiente y tres rechazos sin sesión. Comprobar cookies no ensaya la validación CSRF en producción. La rama de LoginVerificationController::create sin sesión pendiente devuelve una redirección pese a declarar Inertia Response. Revisarla aparte.

Para reproducir el recuento en SQLite, añadir temporalmente en Tests\TestCase de la copia el siguiente método, empezar con requests953.tsv vacío y ejecutar la suite. Agrupar por las dos primeras columnas y cruzar con [rutas de referencia](../audit-crm-acceptance/rutas.tsv). El observador del ensayo se cargó mediante bootstrap alternativo sobre la misma clase base vacía.

```php
protected function setUp(): void
{
    parent::setUp();
    $this->app['events']->listen(\Illuminate\Foundation\Http\Events\RequestHandled::class, function ($event) {
        $route = $event->request->route();
        if ($route instanceof \Illuminate\Routing\Route) {
            file_put_contents(base_path('requests953.tsv'), implode("\t", [
                implode('|', $route->methods()), $route->uri(), $event->response->getStatusCode(),
            ])."\n", FILE_APPEND);
        }
    });
}
```

No se repitieron navegador ni compilaciones. Esta fase revisa el contrato HTTP y no autoriza publicación.
