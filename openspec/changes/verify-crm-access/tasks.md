## 1. Autenticación y permisos de administración
- [x] 1.1 Probar autenticación estricta y límites con respuestas simuladas.
- [x] 1.2 Probar usuarios, roles y permisos con perfiles de acceso distintos.
- [x] 1.3 Validar ambos motores y registrar incidencias y cobertura.
- [x] 1.4 Reproducir y corregir la separación de roles empresariales y exportaciones sin cambiar los roles compartidos.
- [x] 1.5 Aplicar el límite aprobado a credenciales erróneas y comprobar expiración, separación y reinicio.

## Evidencia en tests/Feature/AdminAccessTest.php

Antes de corregir el código fallaron cuatro comprobaciones de las siete iniciales. Se admitía el acceso después del quinto fallo, la modificación de un rol ajeno devolvía una redirección, el cambio de empresa reutilizaba resultados anteriores y el listado de permisos recibía datos de roles.

Se ampliaron los casos a 13 pruebas con 128 aserciones. Se simuló reCAPTCHA y se interceptaron las notificaciones. Se comprobó el rechazo a los 59 segundos y la admisión a los 60, el reinicio del contador y la separación por correo e IP. Con dos empresas vinculadas se probó el segundo factor obligatorio, código incorrecto, caducidad y uso válido. También se verificaron módulo inactivo, escrituras denegadas, concesión y retirada de permisos locales, cambio de empresa para Super Admin y separación de exportaciones.

La suite completa pasó con 154 pruebas y 833 aserciones en cada motor, SQLite en memoria y MySQL exclusivo de pruebas. Para repetir el bloque usar vendor/bin/phpunit tests/Feature/AdminAccessTest.php únicamente en una copia de pruebas aislada con base desechable y servicios simulados. No se verificó entrega de correo real ni el comportamiento de proxies en producción.
