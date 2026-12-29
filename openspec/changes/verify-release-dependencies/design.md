## Context
Los informes anteriores son históricos. El editor utiliza dos sustituciones y SheetJS un archivo externo con integridad fijada.

## Decisions
Trabajar sobre una copia privada sin configuración de la aplicación. Contrastar ambos perfiles de cada gestor. Distinguir caché local, descarga directa y dependencia disponible en ejecución.

## Risks
Un fallo de consulta no equivale a cero avisos. Requieren decisión expresa los riesgos residuales y los cambios de editor que alteren la interfaz.

## Actualización aprobada
La simulación de cinco paquetes falla porque egulias/email-validator corregido exige doctrine/lexer ^3.0.3 y el bloqueo fija 3.0.1. Incluir únicamente esta dependencia adicional. Se acepta expresamente el riesgo residual del editor 1.15.0 con la función de incrustación deshabilitada.
