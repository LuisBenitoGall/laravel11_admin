## Context
El arranque exceptúa admin/companies/select y la ruta declara una exclusión adicional. El cliente Axios ya utiliza la cookie XSRF.

## Decisions
Retirar solo ambas excepciones. En la prueba activar la comprobación real redefiniendo únicamente la omisión de consola. Verificar también con servidor fuera del proceso PHPUnit.

## Risks
Un cliente sin origen válido debe aportar token vigente. La validación no reemplaza la comprobación de vínculo activo.
