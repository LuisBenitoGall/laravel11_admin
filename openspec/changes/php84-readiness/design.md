## Context
Se parte de Laravel 11.48.0 y PHP 8.4.27. Los dos nombres de ruta de estado de cliente y proveedor aportan el valor side.

## Goals / Non-Goals
Eliminar errores y avisos sin cambios de respuesta, formato o traducción.

## Decisions
Conservar orden de argumentos, declarar tipos anulables y mantener los escenarios originales al sustituir las anotaciones. Comprobar la lista de versiones del bloqueo antes y después.

## Risks / Trade-offs
Un servidor con PHP anterior no podrá instalar esta versión. Verificar el entorno de despliegue antes de promoverla.

## Migration Plan
Comprobar sintaxis, requisitos, pruebas en los dos motores y compilaciones. Ante diferencias recuperar los archivos de la etapa anterior en el entorno de pruebas.
