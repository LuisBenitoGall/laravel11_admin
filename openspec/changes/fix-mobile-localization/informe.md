# Fase 13.5 · Presentación móvil e idiomas

Base 2ab82c44 en refactor_laravel13. En 12.5 había 16 desbordamientos de documento en móvil. Los controles de siete listados y la cabecera de agenda admiten varias filas por debajo de md. La barra superior mantiene una fila con desplazamiento horizontal propio. Las tablas conservan su desplazamiento interno. La estructura de escritorio se conserva.

Se corrigieron etiquetas inglesas, paginación y marcadores de filtros y formularios. Se retiró la segunda clave email de lang/en.json que ocultaba la etiqueta. El mensaje de validación permanece en lang/en/validation.php. Se conservaron el español, los datos, los nombres de módulos de negocio y las opciones de catálogo, incluidos tratamientos con claves heredadas. No se modificaron permisos ni rutas.

## Reproducción y resultados

1. Repetir el procedimiento aislado de [12.5](../verify-visual-performance/informe.md) con los tres archivos actuales comprobados por hash. Compilar con npm run build (cliente y SSR correctos). Usar bases SQLite desechables independientes, sin entorno compartido, con correo, colas y HTTP simulados. Regenerar las respuestas en ambos idiomas. Pasaron 46 casos y 92 aserciones. Hubo 28 respuestas 200 y 18 avisos 501 previstos, sin habilitar esos nueve listados.
2. Reproducir el HTML con Playwright y Chrome 159.0.8154.113 a 390 × 844 y 1440 × 900 con reloj fijo, activos locales y tráfico interceptado. Tras estabilizar la página, aplicar [check.cjs](check.cjs) con page, lang, name, width, errors (excepciones y activos ausentes) y translations (JSON del idioma). Revisar etiquetas, marcadores y capturas. Excluir las opciones de tratamiento, conservando el marcador del selector. En account-edit comprobar desplazamiento, alineación y elemento bajo el puntero al final de la barra sin pulsar Eliminar. El módulo extraído se volvió a ejecutar en usuarios, edición de usuario, agenda y cuenta CRM en ambos idiomas móviles, con ocho resultados correctos.
3. [Matriz de resultados](visual.tsv). Las 92 combinaciones pasaron en dos rondas y los 92 pares de PNG coincidieron por SHA-256. Ningún documento excedió el ancho. controles_borde incluye elementos dentro de contenedores desplazables. Sin excepciones de página ni activos compilados ausentes. Persisten cuatro errores de consola por toma bajo el bloqueo de recursos externos observado en 12.5.

La comparación es entre rondas de esta revisión. No constituye una prueba de todos los menús, idiomas, dispositivos ni integraciones reales. La regresión integral de rama sigue prevista en 13.6.1.
