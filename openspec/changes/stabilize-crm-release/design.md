## Context
El [dictamen de 12.6](../assess-release-readiness/informe.md) preserva 74 limitaciones y distingue riesgos funcionales de los operativos.

## Decisions
Cada corrección requiere pruebas de regresión y de denegación cuando proceda. Una ejecución de PHPUnit por sí sola no acredita la rama completa. Aplicar el [protocolo integral](regresion.md) al terminar 13.6 y repetirlo si cambia el código de la candidata.

## Risks
Distinguir pruebas simuladas, controles de navegador y conmutación real. No presentar una prueba omitida como aprobada ni usar datos compartidos.
