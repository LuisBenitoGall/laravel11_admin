# 14.1.I.5 — Corrección previa de aislamiento

Base a39122de. En SQLite antes de corregir, UserOperationsTest reprodujo dos fallos. La ficha de Super Admin exponía una cuenta ajena y from_account aceptaba una vinculación de otra empresa. Las pruebas test_edit_hides_foreign_default_account_even_for_super_admin_without_repairing_data y test_edit_requested_account_needs_a_local_link_to_this_user cubren ambas vías y la selección legítima.

UserEditAccount comprueba el usuario y la empresa del contacto y restringe ambas búsquedas de cuenta a la empresa activa. Si la cuenta predeterminada no está disponible, el identificador de la ficha se presenta como null solo en memoria. Una solicitud inválida conserva la cuenta local válida por defecto. Los registros históricos se mantienen intactos.

## Reproducción

Ejecutar en una copia privada sin .env ni caché de configuración con PHP 8.4.27, APP_ENV=testing, servicios simulados, conexiones externas bloqueadas y datos sintéticos. Usar SQLite en memoria y MySQL 8.4.3 con directorio desechable verificado en loopback.

    php vendor/bin/phpunit --do-not-cache-result --display-skipped tests/Feature/UserOperationsTest.php tests/Feature/ProfileTest.php tests/Feature/SharedUserDeletionTest.php tests/Feature/UsersCreateSendPasswordTest.php tests/Feature/UsersTableContextAwareDeleteTest.php tests/Feature/CostCenterCoverageTest.php tests/Feature/ContactDataTest.php

Tras corregir y antes de extraer se ejecutó también la caracterización del perfil del cambio extract-user-edit-data. MySQL completó 55 pruebas con 854 aserciones. SQLite completó 54 con 834 aserciones y omitió la prueba de notas históricas sin empresa por su esquema. Sin fallos.