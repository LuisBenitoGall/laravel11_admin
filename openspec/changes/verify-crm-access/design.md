## Context
Primer bloque de 9.3 en refactor-laravel13-php84. La referencia 16c48cc3 usa un controlador de acceso que comprueba la contraseña sin pasar por LoginRequest::authenticate. Las exportaciones de roles y permisos compartían una clave que dependía solo de los filtros.

## Goals / Non-Goals
Aplicar el límite autorizado, aislar los roles empresariales y mantener las pantallas, el contrato de reCAPTCHA y la verificación en dos pasos. Mantener el comportamiento de roles globales y universales.

## Decisions
- Reutilizar ensureIsNotRateLimited y throttleKey antes de comprobar las credenciales. Registrar cada fallo de contraseña o cuenta inexistente con ventana de 60 segundos desde el primer fallo. Limpiar el contador al validar credenciales y acceso administrativo. No autenticar al usuario antes de resolver el segundo factor cuando se exige.
- Aplicar CompanyResource::outside a los roles de Spatie vinculados a una empresa. Los roles compartidos tienen company_id nulo, según Company::saveCompanyRole. Conservar los permisos ordinarios y la regla de empresa activa para Super Admin.
- Usar CompanyResource::filterKey en ambas exportaciones. Mantener el tiempo de caché de cinco minutos. La clave incluye ruta, empresa, usuario y filtros.

## Risks / Trade-offs
El límite se aplica a la primera fase de credenciales. No añade un contador al formulario del segundo factor. En un entorno con varios servidores se requiere un almacén compartido para que el contador sea común y una configuración correcta de IP de cliente. La caché de exportaciones conserva su vigencia anterior dentro de la misma combinación de usuario y empresa.

## Migration Plan
Comprobar regresiones con datos sintéticos en SQLite y MySQL. Para contrastar la versión anterior usar una copia independiente de 16c48cc3. No se modifican el esquema ni las dependencias. Evitar volver a la versión anterior en producción sin evaluar las incidencias de aislamiento.
