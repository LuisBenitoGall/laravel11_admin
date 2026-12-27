# Fase 10.11 · Administración de empresas

Cambio vinculado a refactor-laravel13-php84 sobre 1489cda9. Evidencia en tests/Feature/CompanyAdministrationTest.php y cobertura.tsv.

## Escenarios comprobados

- Directorio y sectores. Los listados respetan las vinculaciones del usuario. Se filtra por fecha de creación de empresa y se excluyen cuentas CRM ajenas incluso si el vínculo de categoría es local.
- Alta administrativa. Formulario y envío requieren companies.create. La transacción bloquea el plan activo, usa la tarifa de free por defecto y cero para selección explícita. Los planes ausentes o inactivos se rechazan. El 500 registrado en companies.store corresponde a una excepción artificial tardía que verifica la reversión de empresa, sede, cuenta y vínculo, la limpieza del logotipo y la sesión intacta. Los nuevos logos del alta reciben nombres generados por el almacenamiento.
- Estado, baja y retirada de logo. Solo la empresa activa, incluso para Super Admin. La siguiente petición protegida cierra la sesión si la empresa deja de estar disponible. Una empresa desactivada queda fuera del selector.
- Planes y cuentas. Se reservan nombre y slug incluso tras baja lógica. Se comprueba el historial, el aislamiento de listado y exportación y la cancelación local con estado 2 sin alterar la fecha en reintentos.
- Módulos. Se comprueba el cambio del vínculo local y la actualización de sesión. Por decisión expresa se conserva la diferencia entre la pantalla, que exige company-modules.index y ofrece módulos activos de nivel 3, y company-modules.toggle, que carece de esas restricciones específicas.

## Reproducción y límites

En copia desechable sin configuración cacheada, con PHP 8.4, entorno testing, servicios externos bloqueados, datos sintéticos y almacenamiento simulado para logotipos, ejecutar php vendor/bin/phpunit --filter CompanyAdministrationTest (16 pruebas, 248 aserciones en SQLite) y php vendor/bin/phpunit en ambos motores.

- SQLite en memoria. 381 superadas y una omitida por las notas históricas de ContactDataTest, 5164 aserciones.
- MySQL 8.4 local desechable. 382 superadas, 5184 aserciones. Cierre verificado.
- OpenSpec estricto global. 63 elementos válidos. Sintaxis PHP y git diff --check correctos.
- 1414 solicitudes observadas en SQLite. 24 rutas adicionales con respuestas distintas de 401. Quedan 70 solo con 401, 19 sin GET. El inventario cambia únicamente el permiso de companies.store. Los estados observados no garantizan cobertura de todas las combinaciones de permisos.
- Sin pruebas visuales ni despliegue. Las exportaciones en caché pueden mostrar datos anteriores hasta su vencimiento.
