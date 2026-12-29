# Protección del cambio de empresa

Antes de corregir, POST /admin/companies/select sin token ni origen verificado devolvió 302 y permitió consultar la campaña de B. La nueva prueba también obtuvo 302 donde esperaba 419.

Se retiraron las exclusiones de bootstrap/app.php y routes/web.php. Laravel 13 puede admitir el mismo origen verificado. Sin esa garantía, el token ausente o anterior al login devuelve 419 y A continúa activa. Un token válido con empresa no vinculada devuelve 403. Con B vinculada devuelve 302 y actualiza módulos y configuración.

En la copia aislada ejecutar php vendor/bin/phpunit --filter test_company_selection_requires_csrf_protection_and_an_active_link. La prueba activa el control real durante PHPUnit y comprueba también una cabecera inválida. Véanse la [regresión y verificación web](../verify-access-acceptance/informe.md).

Riesgo pendiente fuera del cambio aprobado para POST. companies.select-get cambia la empresa por GET con companies.index y queda fuera de CSRF. Revisar su sustitución antes del despliegue. Es distinto del selector inicial ausente.
