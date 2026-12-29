## Context
El middleware de Laravel omite controles de petición en pruebas de consola. El navegador puede presentar un origen válido. La ruta de cambio contiene una exclusión cuyo efecto requiere comprobación.

## Decisions
Probar separadamente navegador Chromium y cliente HTTP sin cabecera de origen confiable, en servidor PHP local con SQLite desechable y sesión propia. Partir de un usuario ordinario con una empresa, añadir una segunda vinculación tras el acceso y revocarla durante la sesión. Usar las pruebas específicas para permisos, segundo factor y Super Admin.

## Risks
Distinguir la prueba de acceso no estricto del proveedor real. No registrar contraseñas, tokens, cookies ni cuerpos. Conservar como limitación el GET de selección inicial.
